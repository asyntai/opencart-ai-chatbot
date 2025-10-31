<?php

namespace Opencart\Admin\Controller\Extension\Asyntai\Module;

use \Opencart\System\Engine\Controller;

class Asyntai extends Controller
{
	public function index(): void
	{
		// FORCE DEBUG OUTPUT AT THE TOP
		echo "<div style='background:yellow;padding:10px;'>CONTROLLER CALLED: " . date('H:i:s') . " - GET params: " . print_r($this->request->get, true) . "</div>";
		
		$this->load->language('extension/asyntai/module/asyntai');
		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');
		$this->load->model('setting/event');

		// Ensure storefront injection event exists (self-heal if missing) - view footer
		error_log('ASYNTAI DEBUG: Registering event');
		$this->model_setting_event->deleteEventByCode('asyntai_widget');
		
		// Try multiple action paths to match what works for Tawk
		$actions_to_try = [
			'extension/asyntai/module/asyntai',
			'extension/asyntai/module/asyntai.index',
			'catalog/controller/extension/asyntai/module/asyntai',
			'catalog/controller/extension/asyntai/module/asyntai.index'
		];
		
		foreach ($actions_to_try as $action) {
			$this->model_setting_event->deleteEventByCode('asyntai_widget_' . md5($action));
			$result = $this->model_setting_event->addEvent([
				'code' => 'asyntai_widget_' . md5($action),
				'description' => 'Asyntai chat widget - ' . $action,
				'trigger' => 'catalog/view/common/footer/after',
				'action' => $action,
				'status' => 1,
				'sort_order' => 0,
			]);
			error_log('ASYNTAI DEBUG: Event registered for action ' . $action . ', result = ' . ($result ? 'success' : 'failed'));
		}

        // Keep parity with Tawk: use only view footer after event

		$data = [];

		// Handle debug button - show debug output directly in yellow box
		if (isset($this->request->get['debug']) && $this->request->get['debug'] == 'inject') {
			echo "<div style='background:red;color:white;padding:20px;margin:20px;'>
				<h1>🐛 ASYNTAI DEBUG OUTPUT</h1>
				<hr>
				<h2>Test 1: Direct Script Injection</h2>
				<p>Injecting script directly:</p>
				<script>
				(function() {
					var script = document.createElement('script');
					script.src = 'https://asyntai.com/static/js/chat-widget.js';
					script.setAttribute('data-asyntai-id', 'asyntai_b836b0e525c8');
					document.head.appendChild(script);
					console.log('Asyntai script injected directly from debug');
				})();
				</script>
				<p style='color:lime;'>✅ Script injected! Check browser console and page for widget.</p>
				<hr>
				<h2>Test 2: Settings Check</h2>";
			
			$this->load->model('setting/setting');
			$settings = $this->model_setting_setting->getSetting('module_asyntai', 0);
			echo "<pre>" . print_r($settings, true) . "</pre>";
			
			echo "<hr>
				<h2>Test 3: Events Check</h2>";
			$this->load->model('setting/event');
			$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "event WHERE code LIKE 'asyntai%'");
			if ($query->num_rows > 0) {
				echo "<table border='1' style='color:white;'>";
				echo "<tr><th>Code</th><th>Trigger</th><th>Action</th><th>Status</th></tr>";
				foreach ($query->rows as $row) {
					echo "<tr><td>" . $row['code'] . "</td><td>" . $row['trigger'] . "</td><td>" . $row['action'] . "</td><td>" . ($row['status'] ? 'Enabled' : 'Disabled') . "</td></tr>";
				}
				echo "</table>";
			} else {
				echo "<p style='color:yellow;'>⚠️ No Asyntai events found!</p>";
			}
			
			echo "</div>";
		}

		if ($this->request->server['REQUEST_METHOD'] == 'POST' && $this->validate()) {
			// Only save if we have a site_id (like Tawk only saves when widget is selected)
			if (!empty($this->request->post['module_asyntai_site_id'])) {
				$this->model_setting_setting->editSetting('module_asyntai', $this->request->post, 0);
				$data['success'] = $this->language->get('text_success');
			}
		}

		$settings = $this->model_setting_setting->getSetting('module_asyntai', 0);
		$data['module_asyntai_site_id'] = $settings['module_asyntai_site_id'] ?? '';
		$data['module_asyntai_script_url'] = $settings['module_asyntai_script_url'] ?? '';
		$data['module_asyntai_account_email'] = $settings['module_asyntai_account_email'] ?? '';

		$data['breadcrumbs'] = [];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true)
		];
		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token'], true)
		];

		$data['action'] = $this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token'], true);
		$data['cancel'] = $this->url->link('marketplace/extension', 'user_token=' . $this->session->data['user_token'], true);

		// Iframe to authorize/login on asyntai.com; it will postMessage site_id/script_url back
		$data['asyntai_app_origin'] = 'https://asyntai.com';
		$data['asyntai_iframe_src'] = 'https://asyntai.com/wp_auth.html?platform=opencart';

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		// DEBUG: Test which template is being loaded
		$data['debug_message'] = 'Template loaded at: ' . date('Y-m-d H:i:s');
		
		$this->response->setOutput($this->load->view('extension/asyntai/module/asyntai', $data));
	}

	public function install(): void
	{
		$this->load->model('setting/event');
		$this->load->model('setting/setting');

		// Inject widget script into storefront footer (after)
		$this->model_setting_event->addEvent([
			'code' => 'asyntai_widget',
			'description' => 'Asyntai chat widget',
			'trigger' => 'catalog/view/common/footer/after',
			'action' => 'extension/asyntai/module/asyntai',
			'status' => 1,
			'sort_order' => 0,
		]);

		$current = $this->model_setting_setting->getSetting('module_asyntai', 0);
		$current['module_asyntai_status'] = '1';
		$this->model_setting_setting->editSetting('module_asyntai', $current, 0);
	}

	public function uninstall(): void
	{
		$this->load->model('setting/event');
		$this->model_setting_event->deleteEventByCode('asyntai_widget');
	}

	protected function validate(): bool
	{
		if (!$this->user->hasPermission('modify', 'extension/asyntai/module/asyntai')) {
			$this->session->data['error_warning'] = $this->language->get('error_permission');
			return false;
		}
		return true;
	}

	public function debugInject()
	{
		error_log('ASYNTAI DEBUG: debugInject() method called');
		
		// Clear any previous output
		while (ob_get_level()) {
			ob_end_clean();
		}
		
		header('Content-Type: text/html');
		
		echo "<h1>Asyntai Debug - Direct Script Injection Test</h1>";
		echo "<hr>";
		
		// Test 1: Direct script injection
		echo "<h2>Test 1: Direct Script Injection</h2>";
		echo "<p>Injecting script directly into this page:</p>";
		
		$script = '<script>
(function() {
    // Asyntai Chat Widget
    var script = document.createElement("script");
    script.src = "https://asyntai.com/static/js/chat-widget.js";
    script.setAttribute("data-asyntai-id", "asyntai_b836b0e525c8");
    document.head.appendChild(script);
    console.log("Asyntai script injected directly");
})();
</script>';
		
		echo "<pre>" . htmlspecialchars($script) . "</pre>";
		echo $script;
		
		// Test 2: Check if our twig template works
		echo "<h2>Test 2: Twig Template Test</h2>";
		$this->load->model('setting/setting');
		
		$data = array();
		$data['site_id'] = 'asyntai_b836b0e525c8';
		$data['script_url'] = 'https://asyntai.com/static/js/chat-widget.js';
		
		try {
			$view = $this->load->view('extension/asyntai/module/asyntai', $data);
			echo "<p>Twig template rendered successfully:</p>";
			echo "<pre>" . htmlspecialchars($view) . "</pre>";
			echo $view;
		} catch (Exception $e) {
			echo "<p style='color:red;'>Twig template error: " . $e->getMessage() . "</p>";
		}
		
		// Test 3: Check events in database
		echo "<h2>Test 3: Events in Database</h2>";
		$this->load->model('setting/event');
		
		$query = $this->db->query("SELECT * FROM " . DB_PREFIX . "event WHERE code LIKE 'asyntai%'");
		if ($query->num_rows > 0) {
			echo "<table border='1' style='border-collapse: collapse;'>";
			echo "<tr><th>Code</th><th>Description</th><th>Trigger</th><th>Action</th><th>Status</th></tr>";
			foreach ($query->rows as $row) {
				echo "<tr>";
				echo "<td>" . $row['code'] . "</td>";
				echo "<td>" . $row['description'] . "</td>";
				echo "<td>" . $row['trigger'] . "</td>";
				echo "<td>" . $row['action'] . "</td>";
				echo "<td>" . ($row['status'] ? 'Enabled' : 'Disabled') . "</td>";
				echo "</tr>";
			}
			echo "</table>";
		} else {
			echo "<p style='color:red;'>No Asyntai events found in database!</p>";
		}
		
		// Test 4: Check settings
		echo "<h2>Test 4: Settings in Database</h2>";
		$settings = $this->model_setting_setting->getSetting('module_asyntai', 0);
		echo "<pre>" . print_r($settings, true) . "</pre>";
		
		echo "<hr>";
		echo "<p><a href='" . $this->url->link('extension/asyntai/module/asyntai', 'user_token=' . $this->session->data['user_token'], true) . "'>Back to Asyntai Admin</a></p>";
		
		die();
	}
}


