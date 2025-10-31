<?php

namespace Opencart\Catalog\Controller\Module;

use \Opencart\System\Engine\Controller;

class Asyntai extends Controller
{
	public function index(&$route, &$args, &$output)
	{
		// Prevent double injection
		if (defined('ASYNTAI_INJECTED')) {
			return;
		}
		define('ASYNTAI_INJECTED', true);

		$this->load->model('setting/setting');
		$settings = $this->getSettings();
		$site_id = $settings['module_asyntai_site_id'] ?? '';
		$script_url = $settings['module_asyntai_script_url'] ?? '';

		if (empty($site_id)) {
			return;
		}

		// Create script directly (no twig template needed)
		$script = '<script type="text/javascript">
(function() {
    var script = document.createElement("script");
    script.async = true;
    script.src = "' . ($script_url ?: 'https://asyntai.com/static/js/chat-widget.js') . '";
    script.setAttribute("data-asyntai-id", "' . $site_id . '");
    script.charset = "UTF-8";
    var first = document.getElementsByTagName("script")[0];
    if (first && first.parentNode) {
        first.parentNode.insertBefore(script, first);
    } else {
        document.head.appendChild(script);
    }
})();
</script>';

		$end_body_tag = '</body>';
		if (strpos($output, $end_body_tag) !== false) {
			$output = str_replace($end_body_tag, $script . $end_body_tag, $output);
		} else {
			$output .= $script;
		}
	}

	public function inject(&$route, &$args, &$output)
	{
		error_log('ASYNTAI DEBUG: inject() method called');
		$this->injectScript($output);
	}

	public function injectView(&$route, &$args, &$output)
	{
		error_log('ASYNTAI DEBUG: injectView() method called');
		$this->injectScript($output);
	}

	public function injectHeader(&$route, &$args, &$output)
	{
		error_log('ASYNTAI DEBUG: injectHeader() method called');
		$this->injectScript($output);
	}

	private function injectScript(&$output)
	{
		$this->load->model('setting/setting');
		$settings = $this->getSettings();
		$site_id = $settings['module_asyntai_site_id'] ?? '';
		$script_url = $settings['module_asyntai_script_url'] ?? '';

		error_log('ASYNTAI DEBUG: injectScript() site_id = ' . $site_id);
		error_log('ASYNTAI DEBUG: injectScript() script_url = ' . $script_url);

		if (empty($site_id)) {
			error_log('ASYNTAI DEBUG: No site_id, skipping injection');
			return;
		}

		$script = '<script type="text/javascript">
(function() {
    var script = document.createElement("script");
    script.async = true;
    script.src = "' . ($script_url ?: 'https://asyntai.com/static/js/chat-widget.js') . '";
    script.setAttribute("data-asyntai-id", "' . $site_id . '");
    script.charset = "UTF-8";
    var first = document.getElementsByTagName("script")[0];
    if (first && first.parentNode) {
        first.parentNode.insertBefore(script, first);
    } else {
        document.head.appendChild(script);
    }
    console.log("Asyntai widget injected: " + "' . $site_id . '");
})();
</script>';

		$end_body_tag = '</body>';
		if (strpos($output, $end_body_tag) !== false) {
			$output = str_replace($end_body_tag, $script . $end_body_tag, $output);
			error_log('ASYNTAI DEBUG: Script injection successful');
		} else {
			$output .= $script;
			error_log('ASYNTAI DEBUG: Script appended to output');
		}
	}

	private function getSettings(): array
	{
		$store_id = $this->config->get('config_store_id');
		$settings = $this->model_setting_setting->getSetting('module_asyntai', $store_id);
		if (!$settings) {
			$settings = $this->model_setting_setting->getSetting('module_asyntai', 0);
		}
		return $settings ?: [];
	}
}
