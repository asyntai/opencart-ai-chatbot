<?php
namespace Opencart\Admin\Controller\Extension\Asyntai\Module;

class Asyntai extends \Opencart\System\Engine\Controller {
    private $error = [];

    public function index(): void {
        // Handle reset action: clears saved connection
        if (isset($this->request->get['reset']) && $this->request->get['reset'] == '1' && $this->validate()) {
            $this->model_setting_setting->editSetting('module_asyntai', [
                'module_asyntai_site_id' => '',
                'module_asyntai_script_url' => 'https://asyntai.com/static/js/chat-widget.js',
                'module_asyntai_account_email' => '',
                'module_asyntai_status' => 1,
            ]);
            $this->response->redirect($this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token']));
            return;
        }
        
        $this->load->language('extension/asyntai/module/asyntai');
        $this->document->setTitle($this->language->get('heading_title'));
        $this->load->model('setting/setting');
        
        // Register both stable storefront events (no debug output)
        $this->load->model('setting/event');
        try {
            // Clean up any prior asyntai_* event codes we used
            foreach (['asyntai_inject','asyntai_inject_before','asyntai_inject_after','asyntai_inject_view_after','asyntai_inject_header_before','asyntai_widget','asyntai_widget_ext','asyntai_widget_mod'] as $code) {
                $this->model_setting_event->deleteEventByCode($code);
            }
            // Create both routes to satisfy environment differences; controllers guard duplicates
            $this->model_setting_event->addEvent([
                'code' => 'asyntai_widget_ext',
                'description' => 'Asyntai chat widget (extension route)',
                'trigger' => 'catalog/view/common/footer/after',
                'action' => 'extension/asyntai/module/asyntai',
                'status' => 1,
                'sort_order' => 0,
            ]);
            $this->model_setting_event->addEvent([
                'code' => 'asyntai_widget_mod',
                'description' => 'Asyntai chat widget (module route)',
                'trigger' => 'catalog/view/common/footer/after',
                'action' => 'module/asyntai',
                'status' => 1,
                'sort_order' => 0,
            ]);
        } catch (\Throwable $e) {
            // ignore
        }

        if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->validate()) {
            $settings = [
                'module_asyntai_site_id' => isset($this->request->post['module_asyntai_site_id']) ? trim($this->request->post['module_asyntai_site_id']) : '',
                'module_asyntai_script_url' => !empty($this->request->post['module_asyntai_script_url']) ? $this->request->post['module_asyntai_script_url'] : 'https://asyntai.com/static/js/chat-widget.js',
                'module_asyntai_account_email' => isset($this->request->post['module_asyntai_account_email']) ? trim($this->request->post['module_asyntai_account_email']) : '',
                'module_asyntai_status' => isset($this->request->post['module_asyntai_status']) ? (int)$this->request->post['module_asyntai_status'] : 1,
            ];
            $this->model_setting_setting->editSetting('module_asyntai', $settings);
            $this->session->data['success'] = $this->language->get('text_success');
            $this->response->redirect($this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token']));
        }

        $data['heading_title'] = $this->language->get('heading_title');
        $data['text_edit'] = $this->language->get('text_edit');
        $data['text_enabled'] = $this->language->get('text_enabled');
        $data['text_disabled'] = $this->language->get('text_disabled');
        $data['entry_status'] = $this->language->get('entry_status');
        $data['button_save'] = $this->language->get('button_save');
        $data['button_cancel'] = $this->language->get('button_cancel');
        $data['text_connected'] = $this->language->get('text_connected');
        $data['text_not_connected'] = $this->language->get('text_not_connected');
        $data['entry_wp_auth_notice'] = $this->language->get('entry_wp_auth_notice');

        $data['breadcrumbs'] = [];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_home'),
            'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'])
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('text_extension'),
            'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module')
        ];
        $data['breadcrumbs'][] = [
            'text' => $this->language->get('heading_title'),
            'href' => $this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token'])
        ];

        $data['action'] = $this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token']);
        $data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'] . '&type=module');

        $config_keys = ['module_asyntai_site_id','module_asyntai_script_url','module_asyntai_account_email','module_asyntai_status'];
        foreach ($config_keys as $key) {
            $data[$key] = $this->request->post[$key] ?? $this->config->get($key);
        }
        if (empty($data['module_asyntai_script_url'])) {
            $data['module_asyntai_script_url'] = 'https://asyntai.com/static/js/chat-widget.js';
        }
        if ($data['module_asyntai_status'] === null) {
            $data['module_asyntai_status'] = 1;
        }

        $data['asyntai_iframe_src'] = 'https://asyntai.com/wp-auth';
        $data['asyntai_app_origin'] = 'https://asyntai.com';

        $data['error_warning'] = $this->error['warning'] ?? '';

        $data['header'] = $this->load->controller('common/header');
        $data['column_left'] = $this->load->controller('common/column_left');
        $data['footer'] = $this->load->controller('common/footer');

        $this->response->setOutput($this->load->view('extension/asyntai/module/asyntai', $data));
    }

    public function install(): void {
        $this->load->model('setting/event');
        try {
            $this->model_setting_event->deleteEventByCode('asyntai_inject');
            $this->model_setting_event->deleteEventByCode('asyntai_inject_before');
            $this->model_setting_event->deleteEventByCode('asyntai_inject_after');
            $this->model_setting_event->deleteEventByCode('asyntai_inject_view_after');
        $this->model_setting_event->addEvent('asyntai_inject_before', 'catalog/controller/common/footer/before', 'extension/asyntai/module/asyntai|inject');
        $this->model_setting_event->addEvent('asyntai_inject_after', 'catalog/controller/common/footer/after', 'extension/asyntai/module/asyntai|inject');
        $this->model_setting_event->addEvent('asyntai_inject_view_after', 'catalog/view/common/footer/after', 'extension/asyntai/module/asyntai|injectView');
        $this->model_setting_event->addEvent('asyntai_inject_header_before', 'catalog/controller/common/header/before', 'extension/asyntai/module/asyntai|injectHeader');
        } catch (\Throwable $e) {
            // swallow to avoid spinner on install
        }
    }

    public function uninstall(): void {
        $this->load->model('setting/event');
        $this->model_setting_event->deleteEventByCode('asyntai_inject');
        $this->model_setting_event->deleteEventByCode('asyntai_inject_before');
        $this->model_setting_event->deleteEventByCode('asyntai_inject_after');
    }

    protected function validate(): bool {
        if (!$this->user->hasPermission('modify', 'extension/asyntai/module/asyntai')) {
            $this->error['warning'] = $this->language->get('error_permission');
        }
        return !$this->error;
    }
}



