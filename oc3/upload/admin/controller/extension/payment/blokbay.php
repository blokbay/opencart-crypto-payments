<?php
/**
 * Blokbay crypto payments for OpenCart 3.0.x: settings (Extensions > Extensions > Payments).
 *
 * @author  Blokbay
 * @license MIT
 */
class ControllerExtensionPaymentBlokbay extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('extension/payment/blokbay');

		$this->document->setTitle($this->language->get('heading_title'));

		$this->load->model('setting/setting');

		$token = 'user_token=' . $this->session->data['user_token'];

		if (($this->request->server['REQUEST_METHOD'] == 'POST') && $this->validate()) {
			$post = $this->request->post;

			foreach (array('secret_key', 'webhook_secret', 'public_key', 'api_base') as $key) {
				$post['payment_blokbay_' . $key] = isset($post['payment_blokbay_' . $key]) ? trim((string)$post['payment_blokbay_' . $key]) : '';
			}

			$this->model_setting_setting->editSetting('payment_blokbay', $post);

			$this->session->data['success'] = $this->language->get('text_success');

			$this->response->redirect($this->url->link('marketplace/extension', $token . '&type=payment', true));
		}

		foreach (array('warning', 'secret_key', 'webhook_secret', 'api_base') as $key) {
			$data['error_' . $key] = isset($this->error[$key]) ? $this->error[$key] : '';
		}

		$data['breadcrumbs'] = array(
			array('text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token, true)),
			array('text' => $this->language->get('text_extension'), 'href' => $this->url->link('marketplace/extension', $token . '&type=payment', true)),
			array('text' => $this->language->get('heading_title'), 'href' => $this->url->link('extension/payment/blokbay', $token, true))
		);

		$data['action'] = $this->url->link('extension/payment/blokbay', $token, true);
		$data['cancel'] = $this->url->link('marketplace/extension', $token . '&type=payment', true);
		$data['webhook_url'] = HTTPS_CATALOG . 'index.php?route=extension/payment/blokbay/webhook';

		// Store currency not accepted by Blokbay: notice on the settings page (the method stays hidden for those orders).
		$accepted = array('USD', 'EUR', 'GBP', 'CHF', 'JPY', 'CAD', 'AUD', 'SGD', 'HKD', 'AED');
		$store_currency = strtoupper((string)$this->config->get('config_currency'));
		$data['currency_warning'] = in_array($store_currency, $accepted, true) ? '' : sprintf($this->language->get('text_currency'), $store_currency, implode(', ', $accepted));

		$defaults = array('secret_key' => '', 'webhook_secret' => '', 'public_key' => '', 'api_base' => 'https://blokbay.com', 'pending_status_id' => 1, 'paid_status_id' => 2, 'expired_status_id' => 14, 'status' => 0, 'sort_order' => '');

		foreach ($defaults as $key => $default) {
			$name = 'payment_blokbay_' . $key;

			if (isset($this->request->post[$name])) {
				$data[$name] = $this->request->post[$name];
			} elseif ($this->config->get($name) !== null && $this->config->get($name) !== '') {
				$data[$name] = $this->config->get($name);
			} else {
				$data[$name] = $default;
			}
		}

		$connect = $this->connector();
		$data['blokbay_connect'] = $this->connectHtml($connect);
		list($data['text_advanced'], $data['text_advanced_note']) = $connect->advanced();

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/payment/blokbay', $data));
	}

	protected function validate() {
		if (!$this->user->hasPermission('modify', 'extension/payment/blokbay')) {
			$this->error['warning'] = $this->language->get('error_permission');
		}

		$post = $this->request->post;

		if (!isset($post['payment_blokbay_secret_key']) || !preg_match('/^sk_live_[0-9A-Za-z]{20,100}$/', trim((string)$post['payment_blokbay_secret_key']))) {
			$this->error['secret_key'] = $this->language->get('error_secret_key');
		}

		if (!isset($post['payment_blokbay_webhook_secret']) || strpos(trim((string)$post['payment_blokbay_webhook_secret']), 'whsec_') !== 0) {
			$this->error['webhook_secret'] = $this->language->get('error_webhook_secret');
		}

		if (!empty($post['payment_blokbay_api_base']) && !preg_match('#^https?://#', (string)$post['payment_blokbay_api_base'])) {
			$this->error['api_base'] = $this->language->get('error_api_base');
		}

		return !$this->error;
	}

	/**
	 * One-click connection helper (system/library/blokbay/blokbay_connect.php, copy of plugins/php-shared) in the admin language.
	 */
	private function connector() {
		require_once DIR_SYSTEM . 'library/blokbay/blokbay_connect.php';

		return new BlokbayConnect((string)$this->config->get('payment_blokbay_api_base'), (string)$this->language->get('code'));
	}

	private function link($method, $args = '') {
		return str_replace('&amp;', '&', $this->url->link('extension/payment/blokbay' . ($method !== '' ? '/' . $method : ''), 'user_token=' . $this->session->data['user_token'] . $args, true));
	}

	private function siteUrl() {
		return rtrim(HTTPS_CATALOG, '/');
	}

	private function webhookUrl() {
		return HTTPS_CATALOG . 'index.php?route=extension/payment/blokbay/webhook';
	}

	/**
	 * Settings of the connection, kept under their own code so that saving the form does not remove them.
	 */
	private function setValue($code, $key, $value) {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `code` = '" . $this->db->escape($code) . "' AND `key` = '" . $this->db->escape($key) . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `code` = '" . $this->db->escape($code) . "', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($value) . "', `serialized` = '0'");
	}

	private function saveKeys(array $keys, $via) {
		foreach (array('secret_key', 'public_key', 'webhook_secret') as $name) {
			$this->setValue('payment_blokbay', 'payment_blokbay_' . $name, $keys[$name]);
		}
		$this->setValue('payment_blokbay', 'payment_blokbay_status', '1');
		$this->setValue('blokbay_connect', 'blokbay_connect_connected', (string)json_encode(array('email' => $keys['email'], 'via' => $via, 'time' => time())));
		$this->setValue('blokbay_connect', 'blokbay_connect_webhook_seen', '');
	}

	private function back($result) {
		$this->response->redirect($this->link('', '&blokbay_connect=' . $result));
	}

	/**
	 * Server switch of the connection, kept 6 hours when on and 15 minutes when off or unreachable.
	 */
	private function connectStatus($connect) {
		$cached = json_decode((string)$this->config->get('blokbay_connect_status'), true);

		if (is_array($cached) && isset($cached['base'], $cached['t']) && $cached['base'] === $connect->base() && (int)$cached['t'] > time() - (!empty($cached['connect']) ? 21600 : 900)) {
			return $cached;
		}

		$status = $connect->status() + array('base' => $connect->base(), 't' => time());
		$this->setValue('blokbay_connect', 'blokbay_connect_status', (string)json_encode($status));

		return $status;
	}

	private function connectHtml($connect) {
		$status = $this->connectStatus($connect);
		$sk = (string)$this->config->get('payment_blokbay_secret_key');
		$start = $this->link('connect');
		$html = '';

		if ($sk !== '') {
			$acc = $connect->account($sk);

			if (isset($acc['_code']) && (int)$acc['_code'] === 200) {
				$this->setValue('blokbay_connect', 'blokbay_connect_coins', (string)json_encode(BlokbayConnect::coins($acc)));
			}

			$port = (int)parse_url(HTTPS_CATALOG, PHP_URL_PORT);
			$host = (string)parse_url(HTTPS_CATALOG, PHP_URL_HOST) . ($port ? ':' . $port : '');
			$html .= $connect->statusPanel($acc, (int)$this->config->get('blokbay_connect_webhook_seen'), $host, !empty($status['connect']) ? $start : $connect->base() . '/dashboard/gateway#keys');
		}

		$info = json_decode((string)$this->config->get('blokbay_connect_connected'), true);
		$result = isset($this->request->get['blokbay_connect']) ? (string)$this->request->get['blokbay_connect'] : '';

		return $html . $connect->box($sk !== '', is_array($info) && !empty($info['email']) ? (string)$info['email'] : '', $status, $start, array(
			'action' => $this->link('express'),
			'fields' => '',
			'email'  => (string)$this->config->get('config_email')
		), preg_match('/^[a-z_]{1,20}$/', $result) ? $result : '');
	}

	/**
	 * "Connect with Blokbay": state and PKCE verifier in the session, then the Blokbay connect page.
	 */
	public function connect() {
		$connect = $this->connector();

		if (!$this->user->hasPermission('modify', 'extension/payment/blokbay')) {
			$this->back('failed');
		}

		$state = BlokbayConnect::newState();
		$this->session->data['blokbay_connect_state'] = $state;

		$this->response->redirect($connect->connectUrl(array(
			'site'     => $this->siteUrl(),
			'return'   => $this->link('callback'),
			'webhook'  => $this->webhookUrl(),
			'platform' => 'opencart',
			'state'    => $state['state'],
			'verifier' => $state['verifier']
		)));
	}

	/**
	 * Return from Blokbay: state checked, code exchanged for the keys.
	 */
	public function callback() {
		$connect = $this->connector();
		$saved = isset($this->session->data['blokbay_connect_state']) ? $this->session->data['blokbay_connect_state'] : null;
		unset($this->session->data['blokbay_connect_state']);

		if (!$this->user->hasPermission('modify', 'extension/payment/blokbay')) {
			$saved = null;
		}

		$get = $this->request->get;
		$check = BlokbayConnect::checkReturn($saved, isset($get['state']) ? (string)$get['state'] : '', isset($get['code']) ? (string)$get['code'] : '', isset($get['error']) ? (string)$get['error'] : '');

		if ($check !== 'ok') {
			$this->back($check);
		}

		$res = $connect->token((string)$get['code'], (string)$saved['verifier']);

		if (empty($res['secret_key'])) {
			$this->back('failed');
		}

		$this->saveKeys($res, 'connect');
		$this->back('connected');
	}

	/**
	 * Wallet-only start: new Blokbay account for the email and the wallet.
	 */
	public function express() {
		$connect = $this->connector();

		if (!$this->user->hasPermission('modify', 'extension/payment/blokbay') || $this->request->server['REQUEST_METHOD'] !== 'POST') {
			$this->back('failed');
		}

		$res = $connect->express(array(
			'site'     => $this->siteUrl(),
			'email'    => isset($this->request->post['blokbay_email']) ? (string)$this->request->post['blokbay_email'] : '',
			'wallet'   => isset($this->request->post['blokbay_wallet']) ? (string)$this->request->post['blokbay_wallet'] : '',
			'platform' => 'opencart',
			'webhook'  => $this->webhookUrl()
		));

		if (empty($res['secret_key'])) {
			$this->back(isset($res['error']) ? (string)$res['error'] : 'failed');
		}

		$this->saveKeys($res, 'express');
		$this->back('activated');
	}

	public function install() {
		$this->db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "blokbay_payment` (
			`id` INT(11) NOT NULL AUTO_INCREMENT,
			`payment_id` VARCHAR(40) NOT NULL,
			`order_id` INT(11) NOT NULL,
			`amount` VARCHAR(20) NOT NULL,
			`status` VARCHAR(10) NOT NULL DEFAULT 'pending',
			`created_at` DATETIME NOT NULL,
			`paid_at` DATETIME NULL,
			PRIMARY KEY (`id`),
			UNIQUE KEY `payment_id` (`payment_id`),
			KEY `order_id` (`order_id`)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
	}

	public function uninstall() {
		// The table stays: it links existing orders to their Blokbay payments.
		$this->load->model('setting/setting');

		$this->model_setting_setting->deleteSetting('blokbay_connect');
	}
}
