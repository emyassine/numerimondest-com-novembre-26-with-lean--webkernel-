<?php declare(strict_types=1);

use Webkernel\Database\Blueprint;
use Webkernel\Database\Database;
use Webkernel\Database\Migration;
use Webkernel\Database\Schema;

return new class extends Migration {
    public function up(): void
    {
        $database = Database::connection();
        if (!Schema::hasTable('offering_revisions')) {
            Schema::create('offering_revisions', static function (Blueprint $table): void {
                $table->increments('revision');
                $table->string('status');
                $table->check("\"status\" IN ('draft', 'published')");
                $table->json('catalogue_json');
                $table->timestamp('created_at');
                $table->string('created_by')->default('system');
                $table->uniqueIndex('one_published_offerings', 'status', "\"status\" = 'published'");
            });
        }

        if (!Schema::hasTable('offering_publication_history')) {
            Schema::create('offering_publication_history', static function (Blueprint $table): void {
                $table->integer('revision')->primary('revision');
                $table->json('catalogue_json');
                $table->timestamp('created_at');
                $table->string('created_by');
            });
        }

        if (!Schema::hasTable('quote_snapshots')) {
            Schema::create('quote_snapshots', static function (Blueprint $table): void {
                $table->string('quote_id', 128)->primary('quote_id');
                $table->string('partner_id');
                $table->string('catalog_revision');
                $table->string('pricing_revision');
                $table->string('currency', 3);
                $table->check('length("currency") = 3');
                $table->json('lines_json');
                $table->timestamp('created_at');
                $table->timestamp('expires_at');
            });
        }

        if (!Schema::hasTable('quote_settlements')) {
            Schema::create('quote_settlements', static function (Blueprint $table): void {
                $table->string('quote_id', 128)->primary('quote_id');
                $table->json('settlement_json');
                $table->timestamp('created_at');
                $table->foreign('quote_id', 'quote_snapshots', 'quote_id', 'CASCADE');
            });
        }

        $database->exec("INSERT OR IGNORE INTO offering_publication_history(revision,catalogue_json,created_at,created_by) SELECT revision,catalogue_json,created_at,created_by FROM offering_revisions WHERE status = 'published'");
    }

    public function down(): void
    {
        throw new LogicException('The initial offerings schema contains catalogue and quote history and cannot be rolled back.');
    }
};
