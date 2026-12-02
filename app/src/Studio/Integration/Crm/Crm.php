<?php declare(strict_types=1);

namespace App\Studio\Integration\Crm;

use Throwable;

final class Crm
{
    public static function clientLoginUrl(): string
    {
        return self::siteUrl('authentication/login');
    }

    public static function clientRegistrationUrl(): string
    {
        return self::siteUrl('authentication/register');
    }

    public static function clientTicketsUrl(): string
    {
        return self::siteUrl('clients/open_ticket');
    }

    public static function staffLoginUrl(): string
    {
        if (function_exists('admin_url')) {
            return admin_url('authentication');
        }

        return self::siteUrl('admin/authentication');
    }

    /** @return array{available:bool,client_id:int,staff_id:int} */
    public static function currentAccount(): array
    {
        if (! self::boot()) {
            return ['available' => false, 'client_id' => 0, 'staff_id' => 0];
        }

        try {
            return [
                'available' => true,
                'client_id' => max(0, (int) get_client_user_id()),
                'staff_id' => max(0, (int) get_staff_user_id()),
            ];
        } catch (Throwable) {
            return ['available' => false, 'client_id' => 0, 'staff_id' => 0];
        }
    }

    /** @param array{name:string,email:string,company?:string,phone?:string,message:string} $lead */
    public static function createLead(array $lead): bool
    {
        if (! self::boot()) {
            return false;
        }

        try {
            $crm = &get_instance();
            $crm->load->model('leads_model');
            $statusId = (int) get_option('leads_default_status');
            $sourceId = (int) get_option('leads_default_source');

            if ($statusId < 1) {
                $statusId = (int) (($crm->leads_model->get_status()[0]['id'] ?? 0));
            }
            if ($sourceId < 1) {
                $sourceId = (int) (($crm->leads_model->get_source()[0]['id'] ?? 0));
            }
            if ($statusId < 1 || $sourceId < 1) {
                return false;
            }

            return (bool) $crm->leads_model->add([
                'name' => $lead['name'],
                'email' => $lead['email'],
                'company' => $lead['company'] ?? '',
                'phonenumber' => $lead['phone'] ?? '',
                'description' => $lead['message'],
                'address' => '',
                'status' => $statusId,
                'source' => $sourceId,
                'assigned' => 0,
                'is_public' => 0,
            ]);
        } catch (Throwable $error) {
            error_log('CRM lead creation failed: '.$error->getMessage());
            return false;
        }
    }

    private static function siteUrl(string $uri): string
    {
        if (function_exists('site_url')) {
            return site_url($uri);
        }

        return self::publicBasePath().ltrim($uri, '/');
    }

    private static function publicBasePath(): string
    {
        $projectRoot = rtrim(str_replace('\\', '/', base_path()), '/');
        $crmPath = str_replace('\\', '/', (string) config('nm-studio.real_path_crm', ''));
        if ($projectRoot === '' || ! str_starts_with($crmPath, $projectRoot.'/')) {
            return '/';
        }

        $segments = [];
        foreach (explode('/', substr($crmPath, strlen($projectRoot) + 1)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        return '/'.($segments === [] ? '' : implode('/', $segments).'/');
    }

    private static function boot(): bool
    {
        if (function_exists('get_client_user_id') && function_exists('get_staff_user_id') && function_exists('get_instance')) {
            return true;
        }

        $crmRoot = (string) config('nm-studio.real_path_crm', '');
        $bridge = rtrim($crmRoot, '/\\').DIRECTORY_SEPARATOR.'crm_bridge.php';
        if (! is_file($bridge)) {
            return false;
        }

        try {
            require_once $bridge;
        } catch (Throwable $error) {
            error_log('CRM bridge bootstrap failed: '.$error->getMessage());
            return false;
        }

        return function_exists('get_client_user_id') && function_exists('get_staff_user_id') && function_exists('get_instance');
    }
}
