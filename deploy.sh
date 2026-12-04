#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd -P)"
CONFIG="${WEB_SYNC_CONFIG:-$ROOT/web-sync.config.json}"

# ----------------------------- Colors -----------------------------
use_color() { [[ -t "$1" && -z "${NO_COLOR:-}" ]]; }
if use_color 1; then
    RESET=$'\033[0m'; BOLD=$'\033[1m'; DIM=$'\033[2m'
    RED=$'\033[31m'; GREEN=$'\033[32m'; YELLOW=$'\033[33m'
    BLUE=$'\033[34m'; MAGENTA=$'\033[35m'; CYAN=$'\033[36m'
else
    RESET=''; BOLD=''; DIM=''; RED=''; GREEN=''; YELLOW=''
    BLUE=''; MAGENTA=''; CYAN=''
fi

# -------------------------- Output helpers --------------------------
TOTAL_STEPS=1
step() { printf '\n%s%s[%s/%s]%s %s%s%s\n' "$BOLD" "$BLUE" "$1" "$TOTAL_STEPS" "$RESET" "$BOLD" "$2" "$RESET"; }
ok()   { printf '  %s[OK]%s %s\n' "$GREEN$BOLD" "$RESET" "$*"; }
info() { printf '  %s[i]%s  %s\n' "$CYAN$BOLD" "$RESET" "$*"; }
warn() { printf '  %s[!]%s  %s\n' "$YELLOW$BOLD" "$RESET" "$*"; }
dim()  { printf '      %s%s%s\n' "$DIM" "$*" "$RESET"; }
err()  { printf '  %s[ERROR]%s %s\n' "$BOLD$RED" "$RESET" "$*" >&2; }

print_remote_log() {
    local log=$1 mode=${2:-dim} line
    while IFS= read -r line; do
        if [[ "$mode" == error ]]; then
            printf '      %s%s%s\n' "$RED" "$line" "$RESET" >&2
        else
            dim "$line"
        fi
    done < <(
        sed -E \
            -e $'s/\033\\[[0-9;]*[[:alpha:]]//g' \
            -e 's/^([[:space:]]*)INFO[[:space:]]+/\1[INFO] /' \
            -e 's/^([[:space:]]*)OK[[:space:]]+/\1[OK] /' \
            "$log"
    )
}

usage() {
    cat <<EOF
Usage:
  ${0##*/}  Sync the configured sources, then rebuild production artifacts
  ${0##*/} --help  Show this help
EOF
}

case "${1:-}" in
    "") ;;
    -h|--help) usage; exit 0 ;;
    *) usage >&2; exit 2 ;;
esac

for dependency in jq rsync ssh; do
    command -v "$dependency" >/dev/null 2>&1 || {
        err "Missing required command: $dependency"
        exit 1
    }
done

[[ -r "$CONFIG" ]] || { err "Cannot read deployment config: $CONFIG"; exit 1; }

SERVER="$(jq -er '.server' "$CONFIG")"
USER="$(jq -er '.user' "$CONFIG")"
SSH_PORT="$(jq -er '.ssh_port // 22' "$CONFIG")"
SSH_PASSWORD="$(jq -r '.ssh_password // empty' "$CONFIG")"
[[ "$SSH_PORT" =~ ^[0-9]+$ ]] && (( SSH_PORT > 0 && SSH_PORT < 65536 )) || {
    err "Invalid ssh_port in $CONFIG"
    exit 1
}
HOST="$USER@$SERVER"

    if [[ -n "$SSH_PASSWORD" ]]; then
    command -v sshpass >/dev/null 2>&1 || { err 'Missing required command: sshpass'; exit 1; }
    export SSHPASS="$SSH_PASSWORD"
    SSH_REMOTE="sshpass -e ssh -F /dev/null -p $SSH_PORT -o StrictHostKeyChecking=yes -o ConnectTimeout=15"
    ssh_remote() { sshpass -e ssh -F /dev/null -p "$SSH_PORT" -o StrictHostKeyChecking=yes -o ConnectTimeout=15 "$HOST" "$1" </dev/null; }
else
    SSH_REMOTE="ssh -F /dev/null -p $SSH_PORT -o BatchMode=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=15"
    ssh_remote() { ssh -F /dev/null -p "$SSH_PORT" -o BatchMode=yes -o StrictHostKeyChecking=yes -o ConnectTimeout=15 "$HOST" "$1" </dev/null; }
fi
unset SSH_PASSWORD

# rsync's normal size/mtime quick check avoids reading every unchanged file on
# both machines. Use --checksum only when content-based comparison is required.
RSYNC_OPTIONS=(-az --no-owner --no-group --partial --info=progress2 --stats --timeout=30 --out-format='%i %n%L' -e "$SSH_REMOTE")
CHANGED=false
COMPOSER_CHANGED=false
COMPOSER_PATH_REPOSITORIES=()
COMPOSER_EXTERNAL_PATH_REPOSITORIES=()
COMPOSER_PATH_PACKAGES=()
PATH_REPOSITORIES_CHANGED=false
DEPLOY_COUNT="$(jq -r '[.deploys | to_entries[] | select(if (.value | has("enable")) then (.value.enable == true or .value.enable == 1) else true end)] | length' "$CONFIG")"
TOTAL_STEPS=$((DEPLOY_COUNT + 2))
LOG_DIR="$(mktemp -d "${TMPDIR:-/tmp}/numerimondes-deploy.XXXXXX")"
ACTIVE_PID=''

cleanup() {
    if [[ -n "$ACTIVE_PID" ]]; then
        kill "$ACTIVE_PID" 2>/dev/null || true
    fi
    [[ -t 1 ]] && printf '\033[?25h'
    find "$LOG_DIR" -type f -delete 2>/dev/null || true
    find "$LOG_DIR" -depth -type d -empty -delete 2>/dev/null || true
}
trap cleanup EXIT
trap 'printf "\n"; warn "Interrupted."; exit 130' INT TERM

run_with_spinner() {
    local label=$1 log=$2 status i=0
    shift 2
    "$@" </dev/null >"$log" 2>&1 &
    ACTIVE_PID=$!
    if [[ -t 1 ]]; then
        local frames=('|' '/' '-' '\\')
        printf '\033[?25l'
        while kill -0 "$ACTIVE_PID" 2>/dev/null; do
            printf '\r  %s%s%s %s' "$CYAN" "${frames[i % 4]}" "$RESET" "$label"
            i=$((i + 1))
            sleep 0.1
        done
        printf '\r\033[K\033[?25h'
    else
        info "$label"
    fi
    if wait "$ACTIVE_PID"; then status=0; else status=$?; fi
    ACTIVE_PID=''
    return "$status"
}

run_with_retries() {
    local label=$1 log=$2 max_attempts=3 attempt attempt_log
    shift 2

    for ((attempt = 1; attempt <= max_attempts; attempt++)); do
        attempt_log="$log.attempt-$attempt"
        if run_with_spinner "$label ($attempt/$max_attempts)" "$attempt_log" "$@"; then
            cp -- "$attempt_log" "$log"
            return 0
        fi
        cp -- "$attempt_log" "$log"
        if (( attempt < max_attempts )); then
            warn "$label failed; retrying safely in 2 seconds."
            sleep 2
        fi
    done

    return 1
}

load_composer_path_repositories() {
    local repository source_path relative package_name external_tail
    local -a matches=()
    local -A locked_packages=()

    while IFS= read -r package_name; do
        [[ -n "$package_name" ]] && locked_packages["$package_name"]=1
    # Production deploys run Composer with --no-dev, so only production lock
    # entries are deployment inputs. Dev-only path packages are not installed
    # on the target and must not be transferred or passed to `composer reinstall`.
    done < <(jq -r '.packages[].name' "$ROOT/composer.lock")

    while IFS= read -r repository; do
        [[ -n "$repository" ]] || continue
        if [[ "$repository" == ../* ]]; then
            external_tail=${repository#../}
            if [[ ! "$external_tail" =~ ^[A-Za-z0-9_.-]+(/[A-Za-z0-9_.-]+)*$ || "$external_tail" =~ (^|/)\.(/|$) || "$external_tail" =~ (^|/)\.\.(/|$) ]]; then
                err "Unsafe external Composer path repository URL: $repository"
                return 1
            fi
            source_path="$(realpath -m -- "$ROOT/$repository")"
            [[ "$source_path" == "$(dirname "$ROOT")"/* && -f "$source_path/composer.json" ]] || {
                err "External Composer path repository is not a sibling project: $repository"
                return 1
            }
            if ! jq -e --arg source "$repository" '[.deploys[] | select((.enable // true) == true or (.enable // true) == 1) | select(.source == $source)] | length > 0' "$CONFIG" >/dev/null; then
                err "External Composer path repository has no enabled synchronized deployment source: $repository"
                return 1
            fi
            package_name="$(jq -er '.name | select(test("^[a-z0-9_.-]+/[a-z0-9_.-]+$"))' "$source_path/composer.json")" || {
                err "Invalid Composer package name in $source_path/composer.json"
                return 1
            }
            [[ -n "${locked_packages[$package_name]:-}" ]] || continue
            COMPOSER_EXTERNAL_PATH_REPOSITORIES+=("$repository")
            COMPOSER_PATH_PACKAGES+=("$package_name")
            continue
        fi
        if [[ "$repository" == /* || ! "$repository" =~ ^[A-Za-z0-9_./*-]+$ || "$repository" =~ (^|/)\.\.(/|$) ]]; then
            err "Unsafe or unsupported Composer path repository URL: $repository"
            return 1
        fi

        shopt -s nullglob
        matches=("$ROOT"/$repository)
        shopt -u nullglob
        if ((${#matches[@]} == 0)); then
            err "Composer path repository has no local source: $repository"
            return 1
        fi

        for source_path in "${matches[@]}"; do
            [[ -d "$source_path" && -f "$source_path/composer.json" ]] || continue
            relative=${source_path#"$ROOT"/}
            [[ "$relative" != "$source_path" ]] || {
                err "Composer path repository is outside the project: $source_path"
                return 1
            }
            package_name="$(jq -er '.name | select(test("^[a-z0-9_.-]+/[a-z0-9_.-]+$"))' "$source_path/composer.json")" || {
                err "Invalid Composer package name in $source_path/composer.json"
                return 1
            }
            [[ -n "${locked_packages[$package_name]:-}" ]] || continue
            COMPOSER_PATH_REPOSITORIES+=("$relative")
            COMPOSER_PATH_PACKAGES+=("$package_name")
        done
    done < <(jq -r '.repositories[]? | select(.type == "path") | .url // empty' "$ROOT/composer.json")

    if ((${#COMPOSER_PATH_REPOSITORIES[@]} == 0)); then
        err 'Composer declares path repositories, but none resolved to local packages.'
        return 1
    fi

    return 0
}

sync_composer_repository() {
    local source_path=$1 destination_path=$2 log=$3 attempt
    local -a args=(rsync "${RSYNC_OPTIONS[@]}" --exclude='/.git/' --exclude='/node_modules/')

    for ((attempt = 1; attempt <= 3; attempt++)); do
        if "${args[@]}" "$source_path/" "$HOST:$destination_path/" </dev/null >"$log" 2>&1; then
            return 0
        fi
        (( attempt < 3 )) && sleep 2
    done
    return 1
}

sync_composer_repositories_parallel() {
    local destination=$1 name=$2 repository index=0 pid failed=0
    local -a pids=() paths=() logs=()
    local max_parallel=4

    for repository in "${COMPOSER_PATH_REPOSITORIES[@]}"; do
        # Repositories are independently configured Composer package roots.
        # Keep the worker pool small to avoid saturating shared hosting.
        if (( ${#pids[@]} >= max_parallel )); then
            pid=${pids[0]}
            if ! wait "$pid"; then failed=1; fi
            pids=("${pids[@]:1}")
        fi

        paths+=("$repository")
        logs+=("$LOG_DIR/$(printf '%s_%s' "$name" "$repository" | tr -cs '[:alnum:]_.-' '_').log")
        sync_composer_repository "$ROOT/$repository" "$destination/$repository" "${logs[-1]}" &
        pids+=("$!")
        index=$((index + 1))
    done

    for pid in "${pids[@]}"; do
        if ! wait "$pid"; then failed=1; fi
    done

    for index in "${!paths[@]}"; do
        if grep -qE '^[<>ch*]' "${logs[index]}"; then PATH_REPOSITORIES_CHANGED=true; fi
        if [[ ! -s "${logs[index]}" ]] || ! grep -q 'Number of files' "${logs[index]}"; then
            failed=1
            err "Composer source sync failed: ${paths[index]}"
            while IFS= read -r line; do printf '      %s%s%s\n' "$RED" "$line" "$RESET" >&2; done <"${logs[index]}"
        else
            print_sync_summary "${logs[index]}"
        fi
    done
    return "$failed"
}

print_sync_summary() {
    local log=$1 max=20 count=0 total code color label path line
    total="$(grep -cE '^[<>ch*]' "$log" || true)"
    while IFS= read -r line; do
        [[ "$line" =~ ^([\<\>ch\*])[^[:space:]]*[[:space:]]+(.*)$ ]] || continue
        code=${BASH_REMATCH[1]}
        path=${BASH_REMATCH[2]}
        color="$YELLOW"
        label='M'
        case "$code" in
            '>'|'<') color="$GREEN"; label='SYNC' ;;
            c) color="$YELLOW"; label='META' ;;
            h) color="$CYAN"; label='LINK' ;;
            '*') color="$RED"; label='DEL' ;;
        esac
        printf '      %s%s%s  %s\n' "$color$BOLD" "$label" "$RESET" "$path"
        count=$((count + 1))
        if (( count >= max )); then
            local remaining=$((total - max))
            (( remaining > 0 )) && dim "... and $remaining more changed file(s)"
            break
        fi
    done <"$log"
    if (( total == 0 )); then
        ok 'No changed source files.'
    else
        ok "Synced $total changed file(s)."
    fi
    while IFS= read -r line; do dim "$line"; done < <(grep -E '^(Number of files|Number of created files|Number of deleted files|Total file size|Total transferred file size|sent |received |speedup is)' "$log" || true)
}

load_composer_path_repositories || exit 1

# A Webkernel target is rebuilt after the sync loop. Never allow an incomplete
# enabled entry to be silently skipped by that loop and then build stale remote
# files: require every enabled deployment to declare a usable source and target.
if ! jq -e '
    all(.deploys | to_entries[];
        if (.value | has("enable")) and (.value.enable != true) and (.value.enable != 1) then true
        else
            ((.value.source | type) == "string" and (.value.source | length) > 0)
            and ((.value.dest | type) == "string" and (.value.dest | length) > 0)
            and ((.value.type | type) == "string" and (.value.type | length) > 0)
        end
    )
' "$CONFIG" >/dev/null; then
    err 'Every enabled deployment must define non-empty source, dest, and type values; refusing to build remote artifacts without a source sync.'
    exit 1
fi

while IFS=$'\t' read -r DEPLOY_NAME DEPLOY_SOURCE; do
    [[ -n "$DEPLOY_NAME" && -n "$DEPLOY_SOURCE" ]] || continue
    if [[ "$DEPLOY_SOURCE" = /* ]]; then
        DEPLOY_SOURCE_DIR=$DEPLOY_SOURCE
    else
        DEPLOY_SOURCE_DIR="$ROOT/$DEPLOY_SOURCE"
    fi
    if [[ ! -d "$DEPLOY_SOURCE_DIR" ]]; then
        err "Source directory for $DEPLOY_NAME does not exist: $DEPLOY_SOURCE_DIR"
        exit 1
    fi
done < <(jq -r '.deploys | to_entries[] | select(if (.value | has("enable")) then (.value.enable == true or .value.enable == 1) else true end) | [.key, .value.source] | @tsv' "$CONFIG")

# ------------------------------- Header -------------------------------
printf '\n%s%s+-- Numerimondes : deploy --+%s\n' "$BOLD" "$MAGENTA" "$RESET"
printf '  %sProject %s %s\n' "$DIM" "$RESET" "$(basename "$ROOT")"
printf '  %sTarget  %s %s%s%s (SSH port %s)\n' "$DIM" "$RESET" "$BOLD$GREEN" "$HOST" "$RESET" "$SSH_PORT"
printf '  %sConfig  %s %s\n' "$DIM" "$RESET" "${CONFIG#"$ROOT"/}"

STEP_NUMBER=1
step "$STEP_NUMBER" 'Building local frontend assets'
LOCAL_BUILD_LOG="$LOG_DIR/local-assets.log"
if ! run_with_spinner 'Synchronizing and building frontend assets...' "$LOCAL_BUILD_LOG" "$ROOT/platform" assets:sync; then
    err 'Local frontend asset build failed; deployment was not started.'
    print_remote_log "$LOCAL_BUILD_LOG" error
    exit 1
fi
print_remote_log "$LOCAL_BUILD_LOG"
ok 'Frontend assets are ready to include in the deployment.'

STEP_NUMBER=1
while IFS=$'\t' read -r NAME SOURCE DESTINATION TYPE; do
    [[ -n "$NAME" && -n "$SOURCE" && -n "$DESTINATION" ]] || continue
    STEP_NUMBER=$((STEP_NUMBER + 1))
    if [[ "$SOURCE" = /* ]]; then SOURCE_DIR="$SOURCE"; else SOURCE_DIR="$ROOT/$SOURCE"; fi
    SOURCE_DIR="$(cd -- "$SOURCE_DIR" && pwd -P)"

    step "$STEP_NUMBER" "Syncing $NAME"
    info "$SOURCE_DIR -> $HOST:$DESTINATION/"
    ARGS=(rsync "${RSYNC_OPTIONS[@]}" --exclude='/.git/' --exclude='node_modules/' --exclude='__pycache__/')
    if [[ "$TYPE" == webkernel ]]; then
        ARGS+=(
            # Composer owns installed dependencies; rsync only package sources and project inputs.
            --exclude='/internal/dependencies/'
            --exclude='/.env'
            --exclude='/.env.*'
            --exclude='/node_modules/'
            --exclude='/runtime/cache/*'
            --exclude='/runtime/sessions/'
            --exclude='/runtime/telemetry/'
            --exclude='/storage/private/*'
            --exclude='/storage/databases/*'
            --exclude='/storage/backups/*'
            --exclude='/modules/webkernel/system-panel'
            --exclude='/modules/webkernel/system-installer'
            --exclude='/account/'
            --exclude='account/'
            --exclude='/.yas-deploy-once.json'
            --exclude='/web-sync.config.json'
            --exclude='/deploy-measure-EXPORT.txt'
            --exclude='/deploy.sh'
        )
    fi

    LOG="$LOG_DIR/$(printf '%s' "$NAME" | tr -cs '[:alnum:]_.-' '_').log"
    printf -v DESTINATION_Q '%q' "$DESTINATION"
    if ! ssh_remote "mkdir -p -- $DESTINATION_Q"; then
        err "Could not prepare remote destination for $NAME."
        exit 1
    fi
    if ! run_with_retries "Transferring $NAME..." "$LOG" "${ARGS[@]}" "$SOURCE_DIR/" "$HOST:$DESTINATION/"; then
        err "rsync failed for $NAME."
        while IFS= read -r line; do printf '      %s%s%s\n' "$RED" "$line" "$RESET" >&2; done <"$LOG"
        exit 1
    fi
    print_sync_summary "$LOG"

    # Composer path repositories are build inputs. Transfer them explicitly and
    # verify them remotely before Composer is allowed to mutate installed deps.
    if [[ "$TYPE" == webkernel ]]; then
        if ! sync_composer_repositories_parallel "$DESTINATION" "$NAME"; then
            err "One or more Composer source syncs failed for $NAME."
            exit 1
        fi
    fi

    if grep -qE '^[<>ch*]' "$LOG"; then
        CHANGED=true
        if [[ "$TYPE" == webkernel ]] && grep -qE '^[<>ch*].*(/|[[:space:]])composer\.(json|lock)([[:space:]]|$)' "$LOG"; then
            COMPOSER_CHANGED=true
        fi
    fi

    for MANAGED_DIRECTORY in app config; do
        [[ -d "$SOURCE_DIR/$MANAGED_DIRECTORY" ]] || continue
        MANAGED_LOG="$LOG_DIR/$(printf '%s_%s' "$NAME" "$MANAGED_DIRECTORY" | tr -cs '[:alnum:]_.-' '_').log"
        MANAGED_ARGS=(rsync "${RSYNC_OPTIONS[@]}" --exclude='/.git/' --exclude='node_modules/' --delete)
        info "Mirroring managed source directory: $MANAGED_DIRECTORY/"
        if ! run_with_retries "Syncing $MANAGED_DIRECTORY/ exactly..." "$MANAGED_LOG" "${MANAGED_ARGS[@]}" "$SOURCE_DIR/$MANAGED_DIRECTORY/" "$HOST:$DESTINATION/$MANAGED_DIRECTORY/"; then
            err "rsync failed for managed source directory $MANAGED_DIRECTORY/."
            while IFS= read -r line; do printf '      %s%s%s\n' "$RED" "$line" "$RESET" >&2; done <"$MANAGED_LOG"
            exit 1
        fi
        print_sync_summary "$MANAGED_LOG"
        if grep -qE '^[<>ch*]' "$MANAGED_LOG"; then CHANGED=true; fi
    done
done < <(jq -r '.deploys | to_entries[] | select(if (.value | has("enable")) then (.value.enable == true or .value.enable == 1) else true end) | [.key, .value.source, .value.dest, .value.type] | @tsv' "$CONFIG")

WEBKERNEL_TARGETS="$(jq -r '.deploys | to_entries[] | select(if (.value | has("enable")) then (.value.enable == true or .value.enable == 1) else true end) | select(.value.type == "webkernel") | [.key, .value.dest, (.value.url // "https://numerimondes.com/")] | @tsv' "$CONFIG")"
if [[ -n "$WEBKERNEL_TARGETS" ]]; then
    while IFS=$'\t' read -r DEPLOY_NAME DEPLOY_DESTINATION DEPLOY_URL; do
        [[ -n "$DEPLOY_NAME" && -n "$DEPLOY_DESTINATION" ]] || continue
        STEP_NUMBER=$((STEP_NUMBER + 1))
        step "$STEP_NUMBER" "Building $DEPLOY_NAME"
        info "Webkernel path: $HOST:$DEPLOY_DESTINATION"
        printf -v DEPLOY_DESTINATION_Q '%q' "$DEPLOY_DESTINATION"
        printf -v DEPLOY_URL_Q '%q' "$DEPLOY_URL"
        REMOTE_COMMAND="set -Eeuo pipefail; cd $DEPLOY_DESTINATION_Q; rm -f -- web-sync.config.json deploy.sh"
        for REPOSITORY_PATH in "${COMPOSER_PATH_REPOSITORIES[@]}"; do
            REMOTE_COMMAND+="; test -f '$REPOSITORY_PATH/composer.json' || { echo 'Missing Composer path repository: $REPOSITORY_PATH' >&2; exit 20; }"
        done
        for REPOSITORY_PATH in "${COMPOSER_EXTERNAL_PATH_REPOSITORIES[@]}"; do
            REMOTE_COMMAND+="; test -f '$REPOSITORY_PATH/composer.json' || { echo 'Missing synchronized external Composer path repository: $REPOSITORY_PATH' >&2; exit 20; }"
        done
        REMOTE_COMMAND+="; NEED_COMPOSER_INSTALL=0"
        for PACKAGE_NAME in "${COMPOSER_PATH_PACKAGES[@]}"; do
            printf -v PACKAGE_INSTALL_PATH_Q '%q' "internal/dependencies/$PACKAGE_NAME"
            REMOTE_COMMAND+="; if [ ! -e $PACKAGE_INSTALL_PATH_Q ]; then NEED_COMPOSER_INSTALL=1; fi"
        done
        REMOTE_COMMAND+="; if [ '$COMPOSER_CHANGED' = true ] || [ \"\$NEED_COMPOSER_INSTALL\" -eq 1 ]; then mkdir -p runtime/cache/deploy; RECOVERY_DIR=\$(mktemp -d runtime/cache/deploy/composer-recovery.XXXXXX); cp -a internal/dependencies \"\$RECOVERY_DIR/dependencies\"; COMPOSER_OK=0; for ATTEMPT in 1 2; do if APP_ENV=production APP_URL=$DEPLOY_URL_Q composer install --no-dev --optimize-autoloader --no-interaction --no-progress; then COMPOSER_OK=1; break; fi; echo \"Composer install failed on attempt \$ATTEMPT; restoring installed dependencies before retry.\" >&2; rm -rf internal/dependencies; cp -a \"\$RECOVERY_DIR/dependencies\" internal/dependencies; done; if [ \"\$COMPOSER_OK\" -ne 1 ]; then echo 'Composer install failed after recovery retry.' >&2; exit 21; fi; rm -rf \"\$RECOVERY_DIR\"; fi"
        COMPOSER_PATH_PACKAGE_ARGUMENTS=''
        for PACKAGE_NAME in "${COMPOSER_PATH_PACKAGES[@]}"; do
            printf -v PACKAGE_NAME_Q '%q' "$PACKAGE_NAME"
            COMPOSER_PATH_PACKAGE_ARGUMENTS+=" $PACKAGE_NAME_Q"
        done
        REMOTE_COMMAND+="; APP_ENV=production APP_URL=$DEPLOY_URL_Q composer reinstall --no-autoloader --no-interaction --no-progress$COMPOSER_PATH_PACKAGE_ARGUMENTS"
        REMOTE_COMMAND+="; APP_ENV=production APP_URL=$DEPLOY_URL_Q composer dump-autoload --no-dev --optimize --no-interaction"
        REMOTE_COMMAND+="; APP_ENV=production APP_URL=$DEPLOY_URL_Q ./platform migrate:run"
        REMOTE_COMMAND+="; DEPLOY_OK=0; for ATTEMPT in 1 2; do if NO_COLOR=1 TERM=dumb APP_ENV=production APP_URL=$DEPLOY_URL_Q ./platform deploy:prod; then DEPLOY_OK=1; break; fi; echo \"Artifact build failed for $DEPLOY_NAME on attempt \$ATTEMPT; retrying from the last active generation.\" >&2; done; if [ \"\$DEPLOY_OK\" -ne 1 ]; then echo 'Artifact build failed after retry; the previous active generation remains in place.' >&2; exit 22; fi; mkdir -p runtime/cache/deploy; VERSION=\$(date -u +%Y%m%dT%H%M%S)-\$(od -An -N6 -tx1 /dev/urandom | tr -d ' \\n'); printf '%s\\n' \"\$VERSION\" > runtime/cache/deploy/site-version.tmp; mv runtime/cache/deploy/site-version.tmp runtime/cache/deploy/site-version; printf 'Deploy version: %s\\n' \"\$VERSION\"; if ! NO_COLOR=1 TERM=dumb APP_ENV=production APP_URL=$DEPLOY_URL_Q ./platform simple-site:cache-warm; then echo 'Public route warming reported failures; active deployment remains available.' >&2; fi"
        REMOTE_LOG="$LOG_DIR/$(printf '%s' "$DEPLOY_NAME" | tr -cs '[:alnum:]_.-' '_').build.log"
        if ! run_with_spinner "Running $DEPLOY_NAME build actions..." "$REMOTE_LOG" ssh_remote "$REMOTE_COMMAND"; then
            err "Remote build failed for $DEPLOY_NAME."
            print_remote_log "$REMOTE_LOG" error
            exit 1
        fi
        print_remote_log "$REMOTE_LOG"
        if [[ "$COMPOSER_CHANGED" == true ]]; then
            ok "$DEPLOY_NAME Composer dependencies installed and deployment artifacts activated."
        elif [[ "$PATH_REPOSITORIES_CHANGED" == true ]]; then
            ok "$DEPLOY_NAME local Composer packages refreshed and deployment artifacts activated."
        else
            ok "$DEPLOY_NAME deployment artifacts rebuilt and activated."
        fi
    done <<< "$WEBKERNEL_TARGETS"
else
    ok 'No enabled Webkernel deployments; source synchronization completed.'
fi
printf '\n%s%s[ALL DONE]%s\n\n' "$BOLD" "$GREEN" "$RESET"
