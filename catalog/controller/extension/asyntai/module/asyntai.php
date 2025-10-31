<?php

namespace Opencart\Catalog\Controller\Extension\Asyntai\Module;

use \Opencart\System\Engine\Controller;

class Asyntai extends Controller
{
	public function index(&$route, &$args, &$output)
	{
		// Prevent double injection when multiple events accidentally fire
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
			$output .= $script; // Fallback: append to end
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

