<?php

defined('BASEPATH') or exit('No direct script access allowed');

use Numerimondes\Offerings\Catalog\OfferingType;

class Nm_offerings extends AdminController
{
    private $catalog;

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('nm_offerings/nm_offerings');
        $this->load->library('nm_offerings/nm_offerings_catalog');
        $this->catalog = $this->nm_offerings_catalog;
    }

    public function index()
    {
        if (!$this->can('view')) return $this->deny();
        // Redirect links from the old query-string editor to the descriptive route.
        $legacyId = $this->input->get('id', true);
        if (is_string($legacyId) && $legacyId !== '' && preg_match('/^[a-z0-9][a-z0-9-]*$/', $legacyId)) {
            redirect(admin_url('nm-offerings/edit/' . rawurlencode($legacyId)));
            return;
        }
        if ($this->input->get('new', true) === '1') {
            redirect(admin_url('nm-offerings/create'));
            return;
        }
        try {
            $data = $this->catalogueData();
        } catch (Throwable $error) {
            show_error(html_escape($error->getMessage()), 503, 'Offerings catalogue unavailable');
            return;
        }
        $data['title'] = 'Offerings catalogue';
        $data['can_edit'] = $this->can('edit');
        $data['can_publish'] = $this->can('publish');
        $this->load->view('nm_offerings/index', $data);
    }

    public function create()
    {
        if (!$this->can('edit')) return $this->deny();
        try {
            $data = $this->catalogueData();
        } catch (Throwable $error) {
            show_error(html_escape($error->getMessage()), 503, 'Offerings catalogue unavailable');
            return;
        }
        $data['title'] = 'Create offering';
        $data['selected'] = [
            'id' => '', 'type' => 'service', 'name' => ['en' => ''], 'description' => ['en' => ''],
            'summary' => ['en' => ''], 'industries' => [], 'business_needs' => [], 'prices' => [], 'relations' => [],
            'active' => true, 'visibility' => 'catalog',
        ];
        $data['is_new'] = true;
        $data['can_edit'] = true;
        $this->load->view('nm_offerings/edit', $data);
    }

    public function edit($id = '')
    {
        if (!$this->can('edit')) return $this->deny();
        if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id)) show_404();
        try {
            $data = $this->catalogueData();
        } catch (Throwable $error) {
            show_error(html_escape($error->getMessage()), 503, 'Offerings catalogue unavailable');
            return;
        }
        foreach ($data['offerings'] as $offering) {
            if (($offering['id'] ?? null) === $id) {
                $data['selected'] = $offering;
                break;
            }
        }
        if (!isset($data['selected'])) show_404();
        $data['title'] = 'Edit offering: ' . $id;
        $data['is_new'] = false;
        $data['can_edit'] = true;
        $this->load->view('nm_offerings/edit', $data);
    }

    public function save()
    {
        if (!$this->can('edit')) return $this->deny();
        $originalId = trim((string) $this->input->post('original_id'));
        try {
            $working = $this->catalog->workingCatalogue();
            if ((int) ($working['revision'] ?? 0) !== (int) $this->input->post('base_revision')) {
                throw new RuntimeException('This offering form is based on an older revision. Reload before saving.');
            }
            $offering = $this->offeringFromPost($originalId);
            $revision = $this->catalog->saveOffering($offering, $originalId, get_staff_user_id());
            log_activity('Offerings catalogue draft saved [Revision: ' . $revision . ']');
            set_alert('success', 'Offering saved in catalogue draft.');
            redirect(admin_url('nm-offerings/edit/' . rawurlencode($offering['id'])));
        } catch (Throwable $error) {
            set_alert('danger', html_escape($error->getMessage()));
            redirect($originalId === '' ? admin_url('nm-offerings/create') : admin_url('nm-offerings/edit/' . rawurlencode($originalId)));
        }
    }

    public function publish()
    {
        if (!$this->can('publish')) return $this->deny();
        try {
            $revision = $this->catalog->publish(get_staff_user_id());
            log_activity('Offerings catalogue published [Revision: ' . $revision . ']');
            set_alert('success', 'Catalogue revision ' . $revision . ' is live.');
        } catch (Throwable $error) {
            set_alert('danger', html_escape($error->getMessage()));
        }
        redirect(admin_url('nm-offerings'));
    }

    public function save_questionnaire()
    {
        if (!$this->can('edit')) return $this->deny();
        try {
            $working = $this->catalog->workingCatalogue();
            $expectedRevision = (int) $this->input->post('base_revision');
            if ((int) ($working['revision'] ?? 0) !== $expectedRevision) {
                throw new RuntimeException('This questionnaire form is based on an older revision. Reload the catalogue before saving.');
            }
            $questionnaire = json_decode((string) $this->input->post('questionnaire_json', false), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($questionnaire)) throw new InvalidArgumentException('Questionnaire data must be a JSON object.');
            $catalogue = $working['catalogue'];
            $catalogue['questionnaire'] = $questionnaire;
            $revision = $this->catalog->saveDraft($catalogue, get_staff_user_id());
            log_activity('Offerings questionnaire draft saved [Revision: ' . $revision . ']');
            set_alert('success', 'Questionnaire saved in the catalogue draft.');
        } catch (Throwable $error) {
            set_alert('danger', html_escape($error->getMessage()));
        }
        redirect(admin_url('nm-offerings'));
    }

    public function save_practice_areas()
    {
        if (!$this->can('edit')) return $this->deny();
        try {
            $working = $this->catalog->workingCatalogue();
            $expectedRevision = (int) $this->input->post('base_revision');
            if ((int) ($working['revision'] ?? 0) !== $expectedRevision) {
                throw new RuntimeException('This practice-area form is based on an older revision. Reload the catalogue before saving.');
            }
            $practiceAreas = json_decode((string) $this->input->post('practice_areas_json', false), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($practiceAreas) || !array_is_list($practiceAreas)) {
                throw new InvalidArgumentException('Practice areas must be a JSON list.');
            }
            $catalogue = $working['catalogue'];
            $catalogue['practice_areas'] = $practiceAreas;
            $revision = $this->catalog->saveDraft($catalogue, get_staff_user_id());
            log_activity('Practice areas draft saved [Revision: ' . $revision . ']');
            set_alert('success', 'Practice areas saved in the catalogue draft.');
        } catch (Throwable $error) {
            set_alert('danger', html_escape($error->getMessage()));
        }
        redirect(admin_url('nm-offerings'));
    }

    private function catalogueData()
    {
        $store = $this->catalog->store();
        $draft = $store->current('draft');
        $published = $store->current('published');
        $source = $draft ?: $published;
        $offerings = $source['catalogue']['offerings'] ?? [];
        $questionnaire = $source['catalogue']['questionnaire'] ?? [];
        $taxonomyChoices = ['industries' => [], 'business_needs' => []];
        foreach (($questionnaire['definition']['steps'] ?? []) as $step) {
            $key = match ($step['name'] ?? null) { 'industry' => 'industries', 'business_need' => 'business_needs', default => null };
            if ($key !== null) $taxonomyChoices[$key] = ($step['options'] ?? []) + ($step['more'] ?? []);
        }
        return [
            'offerings' => $offerings,
            'draft_revision' => $draft['revision'] ?? null,
            'published_revision' => $published['revision'] ?? null,
            'offering_count' => count($offerings),
            'can_publish' => $this->can('publish'),
            'source_label' => $draft ? 'Draft' : 'Published snapshot',
            'database_path' => $this->catalog->databasePath(),
            'questionnaire_json' => json_encode($source['catalogue']['questionnaire'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'practice_areas_json' => json_encode($source['catalogue']['practice_areas'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'working_revision' => $source['revision'] ?? 0,
            'offering_types' => array_map(static fn($type) => $type->value, OfferingType::cases()),
            'taxonomy_choices' => $taxonomyChoices,
        ];
    }

    private function offeringFromPost($originalId)
    {
        $offering = [];
        if ($originalId !== '') {
            foreach ($this->catalog->workingCatalogue()['catalogue']['offerings'] ?? [] as $existing) {
                if (($existing['id'] ?? null) === $originalId) { $offering = $existing; break; }
            }
            if ($offering === []) throw new RuntimeException('This offering is no longer available in the current draft.');
        }
        $id = trim((string) $this->input->post('id'));
        if ($originalId !== '' && $id !== $originalId) throw new InvalidArgumentException('An offering ID cannot be changed after creation.');
        $type = trim((string) $this->input->post('type'));
        if (OfferingType::tryFrom($type) === null) throw new InvalidArgumentException('Choose a valid offering type.');
        $offering['id'] = $id;
        $offering['type'] = $type;
        foreach (['name', 'description', 'summary'] as $field) {
            $english = (string) $this->input->post($field . '_en', false);
            $translations = is_array($offering[$field] ?? null) ? $offering[$field] : [];
            if ($field !== 'summary' || $english !== '') $translations['en'] = $english;
            $offering[$field] = $translations;
        }
        foreach (['category', 'practice', 'format', 'engagement', 'status', 'image', 'image_alt', 'image_source'] as $field) {
            $value = trim((string) $this->input->post($field, false));
            if ($value === '') unset($offering[$field]); else $offering[$field] = $value;
        }
        foreach (['industries', 'business_needs'] as $field) {
            $value = $this->input->post($field);
            if (!is_array($value)) $value = [];
            $questionnaire = $this->catalog->workingCatalogue()['catalogue']['questionnaire'] ?? [];
            $taxonomyField = $field === 'industries' ? 'industry' : 'business_need';
            $allowed = [];
            foreach (($questionnaire['definition']['steps'] ?? []) as $step) if (($step['name'] ?? null) === $taxonomyField) $allowed = ($step['options'] ?? []) + ($step['more'] ?? []);
            $selected = array_values(array_unique(array_filter(array_map('strval', $value), static fn($id) => $id !== '')));
            foreach ($selected as $id) if (!array_key_exists($id, $allowed)) throw new InvalidArgumentException('Select taxonomy values from the published questionnaire.');
            $offering[$field] = $selected;
        }
        $prices = $this->input->post('prices');
        $offering['prices'] = [];
        foreach (is_array($prices) ? $prices : [] as $price) {
            if (!is_array($price)) throw new InvalidArgumentException('Each price component must be a form row.');
            $id = trim((string) ($price['id'] ?? ''));
            if ($id === '') continue;
            $component = ['id' => $id, 'billing' => (string) ($price['billing'] ?? '')];
            foreach (['amount_mad', 'minimum_mad', 'maximum_mad', 'percentage'] as $field) {
                $value = trim((string) ($price[$field] ?? ''));
                if ($value !== '') {
                    if (!is_numeric($value)) throw new InvalidArgumentException('Price amounts must be numeric.');
                    $component[$field] = (float) $value;
                }
            }
            $unit = trim((string) ($price['unit'] ?? ''));
            if ($unit !== '') $component['unit'] = $unit;
            $label = trim((string) ($price['label_en'] ?? ''));
            if ($label !== '') $component['label'] = ['en' => $label];
            $basisJson = trim((string) ($price['basis_json'] ?? ''));
            if ($basisJson !== '') {
                $basis = json_decode($basisJson, true);
                if (!is_array($basis) || json_last_error() !== JSON_ERROR_NONE) throw new InvalidArgumentException('Price basis must be a valid JSON object.');
                $component['basis'] = $basis;
            } elseif (($component['billing'] ?? '') === 'percentage') {
                throw new InvalidArgumentException('Percentage prices require a calculation basis.');
            }
            $offering['prices'][] = $component;
        }
        $relations = $this->input->post('relations');
        $offering['relations'] = [];
        foreach (is_array($relations) ? $relations : [] as $relation) {
            if (!is_array($relation)) throw new InvalidArgumentException('Each relationship must be a form row.');
            $target = trim((string) ($relation['offering_id'] ?? ''));
            if ($target === '') continue;
            $offering['relations'][] = [
                'offering_id' => $target,
                'type' => (string) ($relation['type'] ?? ''),
                'optional' => ($relation['optional'] ?? '') === '1',
                'visibility' => (string) ($relation['visibility'] ?? 'detail_only'),
            ];
        }
        $offering['active'] = $this->input->post('active') === '1';
        $visibility = (string) $this->input->post('visibility');
        if (!in_array($visibility, ['catalog', 'detail_only', 'hidden'], true)) throw new InvalidArgumentException('Choose a valid visibility.');
        $offering['visibility'] = $visibility;
        return $offering;
    }

    private function can($capability)
    {
        return has_permission(NM_OFFERINGS_MODULE_NAME, '', $capability);
    }

    private function deny()
    {
        access_denied(NM_OFFERINGS_MODULE_NAME);
    }
}
