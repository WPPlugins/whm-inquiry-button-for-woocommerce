<?php
/**
 * File: includes/class-wpib-license-manager.php  (Free Edition)
 *
 * In the free version, is_premium() always returns false.
 * Pro features are not included in this package at all.
 * Upgrade to Pro at: https://wpcod.online
 *
 * @package WooProductInquiryButton\Free
 */
defined( 'ABSPATH' ) || exit;

class WPIB_License_Manager {

    const OPTION_KEY  = 'wpib_license_key';
    const PLUGIN_SLUG = 'whm-inquiry-button-for-woocommerce';
    const PRO_URL     = 'https://wpcod.online';

    public function is_active(): bool   { return false; }
    public function is_premium(): bool  { return false; }
    public function get_status(): string { return 'free'; }
    public function get_key(): string   { return ''; }
    public function get_domain(): string {
        $host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        return preg_replace( '/^www\./i', '', strtolower( $host ) );
    }
    public function get_data(): array {
        return [
            'code'            => '',
            'status'          => 'free',
            'product'         => 'WooCommerce Product Inquiry Button (Free)',
            'customer'        => '',
            'type'            => 'free',
            'expires'         => '',
            'support_expires' => '',
            'domain'          => $this->get_domain(),
            'last_checked'    => '',
            'email'           => '',
        ];
    }
    public function activate( string $key, string $email = '' ): array {
        return [ 'success' => false, 'message' => 'Please install the Pro version to activate a license.' ];
    }
    public function deactivate(): array {
        return [ 'success' => false, 'message' => 'Not applicable for free version.' ];
    }
    public function verify(): bool { return false; }
    public function schedule_background_verify(): void {}
}
