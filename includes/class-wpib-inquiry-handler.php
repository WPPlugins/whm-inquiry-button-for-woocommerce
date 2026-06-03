<?php
/**
 * Handles the inquiry processing and database operations.
 *
 * @since      1.0.0
 * @package    WooProductInquiryButton
 * @subpackage WooProductInquiryButton/includes
 */

class WPIB_Inquiry_Handler {

    /**
     * The plugin settings.
     *
     * @since    1.0.0
     * @access   private
     * @var      array    $settings    The plugin settings.
     */
    private $settings;

    /**
     * License manager instance.
     *
     * @since    1.0.0
     * @access   private
     * @var      WPIB_License_Manager    $license_manager    The license manager instance.
     */
    private $license_manager;

    /**
     * Initialize the class and set its properties.
     *
     * @since    1.0.0
     * @param    array                   $settings          The plugin settings.
     * @param    WPIB_License_Manager    $license_manager   The license manager instance.
     */
    public function __construct($settings, $license_manager) {
        $this->settings = $settings;
        $this->license_manager = $license_manager;
    }

    /**
     * Get all inquiries
     *
     * @since    1.0.0
     * @param    array     $args    Query arguments.
     * @return   array              Array of inquiries.
     */
    public function get_inquiries($args = array()) {
        global $wpdb;
        
        $defaults = array(
            'per_page' => 20,
            'page' => 1,
            'status' => '',
            'order_by' => 'created_at',
            'order' => 'DESC'
        );
        
        $args = wp_parse_args($args, $defaults);
        
        // Prepare query parameters
        $per_page = intval($args['per_page']);
        $page = intval($args['page']);
        $offset = ($page - 1) * $per_page;
        $status = $args['status'];
        $order_by = $args['order_by'];
        $order = $args['order'];
        
        // Validate order_by and order parameters
        $allowed_order_by = array('id', 'name', 'email', 'product_id', 'status', 'created_at', 'updated_at');
        $allowed_order = array('ASC', 'DESC');
        
        if (!in_array($order_by, $allowed_order_by)) {
            $order_by = 'created_at';
        }
        
        if (!in_array(strtoupper($order), $allowed_order)) {
            $order = 'DESC';
        }
        
        // Build query
        $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        $where = '';
        $where_args = array();
        
        if (!empty($status)) {
            $where = 'WHERE status = %s';
            $where_args[] = $status;
        }
        
        // Get total items — only use prepare() when there are placeholders
        $total_items_query = "SELECT COUNT(*) FROM $table_name $where"; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
        if ( ! empty( $where_args ) ) {
            $total_items = $wpdb->get_var( $wpdb->prepare( $total_items_query, $where_args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        } else {
            $total_items = $wpdb->get_var( $total_items_query ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        }

        // Get items for current page
        $query = "SELECT * FROM $table_name $where ORDER BY {$order_by} {$order} LIMIT %d OFFSET %d";
        $page_args = array_merge( $where_args, [ $per_page, $offset ] );
        // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $table_name escaped via esc_sql()
        $inquiries = $wpdb->get_results( $wpdb->prepare( $query, $page_args ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        // Calculate total pages
        $total_pages = ceil($total_items / $per_page);
        
        return array(
            'inquiries' => $inquiries,
            'total_items' => $total_items,
            'total_pages' => $total_pages,
            'current_page' => $page
        );
    }

    /**
     * Get a single inquiry by ID
     *
     * @since    1.0.0
     * @param    int       $inquiry_id    The inquiry ID.
     * @return   object                   The inquiry object or null.
     */
    public function get_inquiry($inquiry_id) {
        global $wpdb;
        
        $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        $inquiry = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $inquiry_id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        if (!$inquiry) {
            return null;
        }
        
        // Get quote cart items if premium
        $inquiry->cart_items = array();
        
        if ($this->license_manager->is_premium()) {
            $cart_table = esc_sql( $wpdb->prefix . 'wpib_quote_cart_items' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            $inquiry->cart_items = $wpdb->get_results($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
                "SELECT * FROM $cart_table WHERE inquiry_id = %d",
                $inquiry_id
            )); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        }
        
        return $inquiry;
    }

    /**
     * Update inquiry status
     *
     * @since    1.0.0
     * @param    int       $inquiry_id    The inquiry ID.
     * @param    string    $status        The new status.
     * @return   bool                     Whether the update was successful.
     */
    public function update_inquiry_status($inquiry_id, $status) {
        global $wpdb;
        
        $allowed_statuses = array('pending', 'responded', 'converted', 'closed');
        
        if (!in_array($status, $allowed_statuses)) {
            return false;
        }
        
        $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        $updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            $table_name,
            array(
                'status' => $status,
                'updated_at' => current_time('mysql')
            ),
            array('id' => $inquiry_id),
            array('%s', '%s'),
            array('%d')
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        return $updated !== false;
    }

    /**
     * Add a response to an inquiry
     *
     * @since    1.0.0
     * @param    int       $inquiry_id     The inquiry ID.
     * @param    string    $response       The response message.
     * @param    float     $quote_amount   The quoted amount (optional, premium feature).
     * @return   bool                      Whether the update was successful.
     */
    public function add_inquiry_response($inquiry_id, $response, $quote_amount = null) {
        global $wpdb;
        
        $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        $data = array(
            'admin_response' => $response,
            'response_date' => current_time('mysql'),
            'status' => 'responded',
            'updated_at' => current_time('mysql')
        );
        
        $format = array('%s', '%s', '%s', '%s');
        
        if ($quote_amount !== null && $this->license_manager->is_premium()) {
            $data['quote_amount'] = $quote_amount;
            $format[] = '%f';
        }
        
        $updated = $wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            $table_name,
            $data,
            array('id' => $inquiry_id),
            $format,
            array('%d')
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        return $updated !== false;
    }

    /**
     * Delete an inquiry
     *
     * @since    1.0.0
     * @param    int       $inquiry_id    The inquiry ID.
     * @return   bool                     Whether the deletion was successful.
     */
    public function delete_inquiry($inquiry_id) {
        global $wpdb;
        
        $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        $deleted = $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            $table_name,
            array('id' => $inquiry_id),
            array('%d')
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        if ($deleted && $this->license_manager->is_premium()) {
            // Delete associated quote cart items
            $cart_table = esc_sql( $wpdb->prefix . 'wpib_quote_cart_items' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            $wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
                $cart_table,
                array('inquiry_id' => $inquiry_id),
                array('%d')
            ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        }
        
        return $deleted !== false;
    }

    /**
     * Convert inquiry to WooCommerce order (premium feature)
     *
     * @since    1.0.0
     * @param    int       $inquiry_id    The inquiry ID.
     * @return   int                      The order ID or 0 on failure.
     */
    public function convert_to_order($inquiry_id) {
        // Check if premium is active
        if (!$this->license_manager->is_premium()) {
            return 0;
        }
        
        // Get inquiry data
        $inquiry = $this->get_inquiry($inquiry_id);
        if (!$inquiry) {
            return 0;
        }
        
        // Get cart items
        $cart_items = $inquiry->cart_items;
        if (empty($cart_items)) {
            // If no cart items, create a single item order from the original product
            $product_id = $inquiry->product_id;
            $product = wc_get_product($product_id);
            
            if (!$product) {
                return 0;
            }
            
            $cart_items = array(
                (object)array(
                    'product_id' => $product_id,
                    'variation_id' => null,
                    'quantity' => 1
                )
            );
        }
        
        try {
            // Create order
            $order = wc_create_order(array(
                'status' => 'pending',
                // translators: %s and %d are replaced with dynamic values.
                'customer_note' => sprintf(__('Order created from inquiry #%d', 'whm-inquiry-button-for-woocommerce'), $inquiry->id),
                'created_via' => 'product_inquiry'
            ));
            
            // Add customer information
            $address = array(
                'first_name' => $inquiry->name,
                'email' => $inquiry->email,
                'phone' => $inquiry->phone
            );
            
            $order->set_address($address, 'billing');
            $order->set_address($address, 'shipping');
            
            // Add products
            foreach ($cart_items as $item) {
                $product_id = $item->product_id;
                $variation_id = $item->variation_id;
                $quantity = $item->quantity;
                
                if ($variation_id) {
                    $product = wc_get_product($variation_id);
                } else {
                    $product = wc_get_product($product_id);
                }
                
                if (!$product) {
                    continue;
                }
                
                // Apply quote price if available
                $item_total = null;
                if (!empty($inquiry->quote_amount) && count($cart_items) === 1) {
                    $item_total = $inquiry->quote_amount;
                }
                
                // Add line item
                $item_id = $order->add_product($product, $quantity);
                
                // Set custom price if quote amount is available
                if ($item_total !== null) {
                    $item = $order->get_item($item_id);
                    $item->set_subtotal($item_total);
                    $item->set_total($item_total);
                    $item->save();
                }
                
                // Add custom data from the inquiry
                if (!empty($item->custom_data)) {
                    $custom_data = maybe_unserialize($item->custom_data);
                    if (is_array($custom_data)) {
                        foreach ($custom_data as $key => $value) {
                            wc_add_order_item_meta($item_id, $key, $value);
                        }
                    }
                }
            }
            
            // Recalculate totals
            $order->calculate_totals();
            
            // Add order note with inquiry details
            // translators: %s and %d are replaced with dynamic values.
            $note = sprintf(__('Order created from inquiry #%d', 'whm-inquiry-button-for-woocommerce'), $inquiry->id) . "\n";
            // translators: %s and %d are replaced with dynamic values.
            $note .= sprintf(__('Customer Message: %s', 'whm-inquiry-button-for-woocommerce'), $inquiry->message);
            
            $order->add_order_note($note);
            
            // Store the inquiry ID in order meta
            update_post_meta($order->get_id(), '_wpib_inquiry_id', $inquiry->id);
            
            // Update inquiry status
            $this->update_inquiry_status($inquiry_id, 'converted');
            
            return $order->get_id();
        } catch (Exception $e) {
            // error_log('WPIB - Failed to create order: ' . $e->getMessage()); // removed for production
            return 0;
        }
    }

    /**
     * Get statistics for inquiries
     *
     * @since    1.0.0
     * @return   array    The statistics.
     */
    public function get_statistics() {
        global $wpdb;
        
        $table_name = esc_sql( $wpdb->prefix . 'wpib_inquiries' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        // Total inquiries
        $total_inquiries = $wpdb->get_var("SELECT COUNT(*) FROM $table_name"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        // Inquiries by status
        $pending_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'pending'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        $responded_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'responded'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        $converted_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'converted'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        $closed_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE status = 'closed'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
        
        // Inquiries in the last month
        $last_month = gmdate('Y-m-d', strtotime('-1 month'));
        $recent_count = $wpdb->get_var($wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            "SELECT COUNT(*) FROM $table_name WHERE created_at >= %s",
            $last_month
        )); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        // Conversion rate
        $conversion_rate = 0;
        if ($total_inquiries > 0) {
            $conversion_rate = ($converted_count / $total_inquiries) * 100;
        }
        
        // Average response time (in hours) for responded inquiries
        $avg_response_time = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, response_date)) 
            FROM $table_name 
            WHERE status = 'responded' OR status = 'converted'"
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        if ($avg_response_time === null) {
            $avg_response_time = 0;
        }
        
        // Top products with inquiries
        $top_products = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.SchemaChange
            "SELECT product_id, COUNT(*) AS count 
            FROM $table_name 
            GROUP BY product_id 
            ORDER BY count DESC 
            LIMIT 5"
        ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        
        return array(
            'total' => $total_inquiries,
            'pending' => $pending_count,
            'responded' => $responded_count,
            'converted' => $converted_count,
            'closed' => $closed_count,
            'recent' => $recent_count,
            'conversion_rate' => round($conversion_rate, 2),
            'avg_response_time' => round($avg_response_time, 1),
            'top_products' => $top_products
        );
    }
}