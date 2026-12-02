<?php
namespace Opencart\Admin\Controller\Extension\Blokbay\Payment;
/**
 * Class Blokbay
 *
 * Settings of the Blokbay payment method (Extensions > Extensions > Payments).
 *
 * @author  Blokbay
 * @license MIT
 */
class Blokbay extends \Opencart\System\Engine\Controller {
	public function index(): void {
		$this->load->language('extension/blokbay/payment/blokbay');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', $token)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', $token . '&type=payment')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/blokbay/payment/blokbay', $token)
		];

		$data['save'] = $this->url->link('extension/blokbay/payment/blokbay.save', $token);
		$data['back'] = $this->url->link('marketplace/extension', $token . '&type=payment');

		$data['webhook_url'] = HTTP_CATALOG . 'index.php?route=extension/blokbay/payment/blokbay.webhook';

		// Store currency not accepted by Blokbay: notice on the settings page (the method stays hidden for those orders).
		$accepted = array('USD', 'EUR', 'GBP', 'CHF', 'JPY', 'CAD', 'AUD', 'SGD', 'HKD', 'AED');
		$store_currency = strtoupper((string)$this->config->get('config_currency'));
		$data['currency_warning'] = in_array($store_currency, $accepted, true) ? '' : sprintf($this->language->get('text_currency'), $store_currency, implode(', ', $accepted));

		foreach (['secret_key', 'webhook_secret', 'public_key', 'api_base', 'status', 'sort_order'] as $key) {
			$data['payment_blokbay_' . $key] = (string)$this->config->get('payment_blokbay_' . $key);
		}

		if ($data['payment_blokbay_api_base'] === '') {
			$data['payment_blokbay_api_base'] = 'https://blokbay.com';
		}

		$data['payment_blokbay_pending_status_id'] = (int)($this->config->get('payment_blokbay_pending_status_id') ?: 1);
		$data['payment_blokbay_paid_status_id'] = (int)($this->config->get('payment_blokbay_paid_status_id') ?: 2);
		$data['payment_blokbay_expired_status_id'] = (int)($this->config->get('payment_blokbay_expired_status_id') ?: 14);

		$connect = $this->connector();
		$data['blokbay_connect'] = $this->connectHtml($connect);
		list($data['text_advanced'], $data['text_advanced_note']) = $connect->advanced();

		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/blokbay/payment/blokbay', $data));
	}

	public function save(): void {
		$this->load->language('extension/blokbay/payment/blokbay');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/blokbay/payment/blokbay')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$post = $this->request->post;

		if (!isset($post['payment_blokbay_secret_key']) || !preg_match('/^sk_live_[0-9A-Za-z]{20,100}$/', trim((string)$post['payment_blokbay_secret_key']))) {
			$json['error']['secret_key'] = $this->language->get('error_secret_key');
		}

		if (!isset($post['payment_blokbay_webhook_secret']) || strpos(trim((string)$post['payment_blokbay_webhook_secret']), 'whsec_') !== 0) {
			$json['error']['webhook_secret'] = $this->language->get('error_webhook_secret');
		}

		if (!empty($post['payment_blokbay_api_base']) && !preg_match('#^https?://#', (string)$post['payment_blokbay_api_base'])) {
			$json['error']['api_base'] = $this->language->get('error_api_base');
		}

		if (!$json) {
			foreach (['secret_key', 'webhook_secret', 'public_key', 'api_base'] as $key) {
				$post['payment_blokbay_' . $key] = trim((string)($post['payment_blokbay_' . $key] ?? ''));
			}

			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('payment_blokbay', $post);

			$json['success'] = $this->language->get('text_success');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * One-click connection helper (system/library/blokbay_connect.php, copy of plugins/php-shared) in the admin language.
	 */
	private function connector(): \BlokbayConnect {
		require_once DIR_EXTENSION . 'blokbay/system/library/blokbay_connect.php';

		return new \BlokbayConnect((string)$this->config->get('payment_blokbay_api_base'), (string)$this->language->get('code'));
	}

	private function link(string $method, string $args = ''): string {
		return str_replace('&amp;', '&', $this->url->link('extension/blokbay/payment/blokbay' . ($method !== '' ? '.' . $method : ''), 'user_token=' . $this->session->data['user_token'] . $args));
	}

	private function siteUrl(): string {
		return rtrim(HTTP_CATALOG, '/');
	}

	private function webhookUrl(): string {
		return HTTP_CATALOG . 'index.php?route=extension/blokbay/payment/blokbay.webhook';
	}

	/**
	 * Settings of the connection, kept under their own code so that saving the form does not remove them.
	 */
	private function setValue(string $key, string $value): void {
		$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `code` = 'blokbay_connect' AND `key` = '" . $this->db->escape($key) . "'");
		$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `code` = 'blokbay_connect', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($value) . "', `serialized` = '0'");
	}

	private function saveKeys(array $keys, string $via): void {
		foreach (['secret_key', 'public_key', 'webhook_secret', 'status'] as $name) {
			$key = 'payment_blokbay_' . $name;
			$this->db->query("DELETE FROM `" . DB_PREFIX . "setting` WHERE `store_id` = '0' AND `code` = 'payment_blokbay' AND `key` = '" . $this->db->escape($key) . "'");
			$this->db->query("INSERT INTO `" . DB_PREFIX . "setting` SET `store_id` = '0', `code` = 'payment_blokbay', `key` = '" . $this->db->escape($key) . "', `value` = '" . $this->db->escape($name === 'status' ? '1' : $keys[$name]) . "', `serialized` = '0'");
		}
		$this->setValue('blokbay_connect_connected', (string)json_encode(['email' => $keys['email'], 'via' => $via, 'time' => time()]));
		$this->setValue('blokbay_connect_webhook_seen', '');
	}

	private function back(string $result): void {
		$this->response->redirect($this->link('', '&blokbay_connect=' . $result));
	}

	/**
	 * Server switch of the connection, kept 6 hours when on and 15 minutes when off or unreachable.
	 */
	private function connectStatus(\BlokbayConnect $connect): array {
		$cached = json_decode((string)$this->config->get('blokbay_connect_status'), true);

		if (is_array($cached) && isset($cached['base'], $cached['t']) && $cached['base'] === $connect->base() && (int)$cached['t'] > time() - (!empty($cached['connect']) ? 21600 : 900)) {
			return $cached;
		}

		$status = $connect->status() + ['base' => $connect->base(), 't' => time()];
		$this->setValue('blokbay_connect_status', (string)json_encode($status));

		return $status;
	}

	private function connectHtml(\BlokbayConnect $connect): string {
		$status = $this->connectStatus($connect);
		$sk = (string)$this->config->get('payment_blokbay_secret_key');
		$start = $this->link('connect');
		$html = '';

		if ($sk !== '') {
			$acc = $connect->account($sk);

			if (isset($acc['_code']) && (int)$acc['_code'] === 200) {
				$this->setValue('blokbay_connect_coins', (string)json_encode(\BlokbayConnect::coins($acc)));
			}

			$port = (int)parse_url(HTTP_CATALOG, PHP_URL_PORT);
			$host = (string)parse_url(HTTP_CATALOG, PHP_URL_HOST) . ($port ? ':' . $port : '');
			$html .= $connect->statusPanel($acc, (int)$this->config->get('blokbay_connect_webhook_seen'), $host, !empty($status['connect']) ? $start : $connect->base() . '/dashboard/gateway#keys');
		}

		$info = json_decode((string)$this->config->get('blokbay_connect_connected'), true);
		$result = isset($this->request->get['blokbay_connect']) ? (string)$this->request->get['blokbay_connect'] : '';

		return $html . $connect->box($sk !== '', is_array($info) && !empty($info['email']) ? (string)$info['email'] : '', $status, $start, [
			'action' => $this->link('express'),
			'fields' => '',
			'email'  => (string)$this->config->get('config_email')
		], preg_match('/^[a-z_]{1,20}$/', $result) ? $result : '');
	}

	/**
	 * "Connect with Blokbay": state and PKCE verifier in the session, then the Blokbay connect page.
	 */
	public function connect(): void {
		if (!$this->user->hasPermission('modify', 'extension/blokbay/payment/blokbay')) {
			$this->back('failed');

			return;
		}

		$connect = $this->connector();
		$state = \BlokbayConnect::newState();
		$this->session->data['blokbay_connect_state'] = $state;

		$this->response->redirect($connect->connectUrl([
			'site'     => $this->siteUrl(),
			'return'   => $this->link('callback'),
			'webhook'  => $this->webhookUrl(),
			'platform' => 'opencart',
			'state'    => $state['state'],
			'verifier' => $state['verifier']
		]));
	}

	/**
	 * Return from Blokbay: state checked, code exchanged for the keys.
	 */
	public function callback(): void {
		$connect = $this->connector();
		$saved = isset($this->session->data['blokbay_connect_state']) ? $this->session->data['blokbay_connect_state'] : null;
		unset($this->session->data['blokbay_connect_state']);

		if (!$this->user->hasPermission('modify', 'extension/blokbay/payment/blokbay')) {
			$saved = null;
		}

		$get = $this->request->get;
		$check = \BlokbayConnect::checkReturn($saved, isset($get['state']) ? (string)$get['state'] : '', isset($get['code']) ? (string)$get['code'] : '', isset($get['error']) ? (string)$get['error'] : '');

		if ($check !== 'ok') {
			$this->back($check);

			return;
		}

		$res = $connect->token((string)$get['code'], (string)$saved['verifier']);

		if (empty($res['secret_key'])) {
			$this->back('failed');

			return;
		}

		$this->saveKeys($res, 'connect');
		$this->back('connected');
	}

	/**
	 * Wallet-only start: new Blokbay account for the email and the wallet.
	 */
	public function express(): void {
		if (!$this->user->hasPermission('modify', 'extension/blokbay/payment/blokbay') || $this->request->server['REQUEST_METHOD'] !== 'POST') {
			$this->back('failed');

			return;
		}

		$res = $this->connector()->express([
			'site'     => $this->siteUrl(),
			'email'    => isset($this->request->post['blokbay_email']) ? (string)$this->request->post['blokbay_email'] : '',
			'wallet'   => isset($this->request->post['blokbay_wallet']) ? (string)$this->request->post['blokbay_wallet'] : '',
			'platform' => 'opencart',
			'webhook'  => $this->webhookUrl()
		]);

		if (empty($res['secret_key'])) {
			$this->back(isset($res['error']) ? (string)$res['error'] : 'failed');

			return;
		}

		$this->saveKeys($res, 'express');
		$this->back('activated');
	}

	public function install(): void {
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

	public function uninstall(): void {
		// The table stays: it links existing orders to their Blokbay payments.
		$this->load->model('setting/setting');

		$this->model_setting_setting->deleteSetting('blokbay_connect');
	}
}
