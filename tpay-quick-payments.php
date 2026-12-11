<?php

/**
 * Plugin Name: Tpay Quick Payments
 * Plugin URI: https://21t.cc
 * Description: Quick Payments for Wordpress, by Tpay.
 * Version: 1.0.1
 * Author: Team Tpay
 * Author URI: https://21t.cc/about/
 * License: GPL2
 */

require_once __DIR__.'/tpay-php/Tpay.php';
use Tpay\Api\Api;

require_once __DIR__.'/includes/tpay-settings.php';

add_action('plugins_loaded', 'wordpressTpayInit', 0);

function wordpressTpayInit()
{
    if (!headers_sent() && session_status() === PHP_SESSION_NONE && (!defined('REST_REQUEST') || !REST_REQUEST))
    {
        @session_start();
    }
    // Adding constants
    if (!defined('TPAY_BASE_NAME'))
    {
        define('TPAY_BASE_NAME', plugin_basename(__FILE__));
    }

    if (!defined('TPAY_REDIRECT_URL'))
    {
        // admin-post.php is a file that contains methods for us to process HTTP requests
        define('TPAY_REDIRECT_URL', esc_url( admin_url('admin-post.php') ));
    }

    // The main plug in class
    class WP_Tpay
    {
        public function __construct()
        {
            $this->id = 'tpay';
            $this->method = 'Tpay';
            $this->icon = plugins_url('images/logo.png', __FILE__);
            $this->has_fields = false;

            // initializing our object with all the setting variables
            $this->title = get_option('title_field');
            $this->description = get_option('description_field');
            $this->keyID = get_option('key_id_field');
            $this->keySecret = get_option('key_secret_field');
            $this->paymentAction = get_option('payment_action_field');

            // The checkout function is released when the pay now button is clicked
            $this->liveurl = 'https://api.21t.cc/form/checkout.js';

            $this->message = "";

            // Creates the settings page
            $settings = new TPAY_Settings();

            // Creates a customizable tag for us to place our pay button anywhere using [TPAY]
            add_shortcode('TPAY', array($this, 'checkout'));
            // Order is created before response is checked, and is done by giving a lower priority
            add_action('init', array($this, 'tpayOrderCreationResponse'),9);
            // check_tpay_response is called when form data is sent to admin-post.php
            add_action('init', array($this, 'wpCheckTpayResponse'),10);
            // Adding links on the plugin page for docs, support and settings
            add_filter('plugin_action_links_' . TPAY_BASE_NAME, array($this, 'tpayPluginLinks'));
        }

        /**
         * Creating the settings link from the plug ins page
        **/
        function tpayPluginLinks($links)
        {
            $pluginLinks = array(
                            'settings' => '<a href="'. esc_url(admin_url('admin.php?page=tpay')) .'">Settings</a>',
                            'docs'     => '<a href="https://21t.cc">Docs</a>',
                            'support'  => '<a href="http://support.21t.cc/new-ticket">Support</a>'
                        );

            $links = array_merge($links, $pluginLinks);

            return $links;
        }

        /**
         * This method is used to generate the pay button using wordpress shortcode [TPAY]
        **/
        function checkout()
        {
            $html = $this->generateTpayOrderForm();
            return $html;
        }

        /**
         * Generates the order form
        **/
        function generateTpayOrderForm()
        {
            $pageID = get_the_ID();
            $metadata = get_post_meta($pageID);
            $amount = isset($metadata['amount'][0]) ? (float) $metadata['amount'][0] : 0.0;

            if (!empty($this->keyID) && !empty($this->keySecret) && $amount > 0)
            {
                $buttonHtml = file_get_contents(__DIR__.'/frontend/checkout.phtml');

                $keys = array("#liveurl#", "#redirectUrl#", "#pageID#");
                $values = array($this->liveurl, TPAY_REDIRECT_URL, $pageID);

                $_SESSION['tpay_QP_amount'] = round($amount, 2);

                return str_replace($keys, $values, $buttonHtml);
            }

            return null;
        }


        function tpayOrderCreationResponse()
        {
            if (isset($_GET['action']) && $_GET['action'] === 'create_order' && !empty($_GET['page_id']))
            {
                $orderID = 'WP_' . mt_rand(100000, 999999999);
                $pageID = (int) $_GET['page_id'];
                $metadata = get_post_meta($pageID);
                $tpayArgs = array();

                if (empty($metadata) || empty($metadata['amount'][0]))
                {
                    $tpayArgs['error'] = 'Post with given page ID or amount not found';
                }
                else
                {
                    $amount = round((float) $metadata['amount'][0], 2);
                    $productInfo = $this->getProductDecription($metadata, $pageID);
                    $name = $this->getProductName($metadata);

                    $api = new Api($this->keyID, $this->keySecret);
                    $data = $this->getOrderCreationData($orderID, $amount);

                    try
                    {
                        $tpayOrder = $api->order->create($data);
                    }
                    catch (Exception $e)
                    {
                        $tpayArgs['error'] = 'Wordpress Error : ' . $e->getMessage();
                    }

                    if (!isset($tpayArgs['error']))
                    {
                        $createdId = (string) ($tpayOrder['id'] ?? $orderID);
                        $_SESSION['tpay_QP_order_id'] = $createdId;
                        $_SESSION['tpay_QP_amount'] = $amount;

                        $tpayArgs = array(
                            'key'         => $this->keyID,
                            'name'        => $name,
                            'amount'      => number_format($amount, 2, '.', ''),
                            'currency'    => 'INR',
                            'description' => $productInfo,
                            'order_id'    => $createdId
                        );
                    }
                }

                header('Content-Type: application/json');
                echo json_encode($tpayArgs);
                exit;
            }
        }

        function getProductName($metadata)
        {
            // Set custom field on page called 'name' to name of the product or whatever you like
            if (isset($metadata['name'][0]) and !empty($metadata['name'][0]))
            {
                $name = $metadata['name'][0];
            }

            // If name isn't set, default is the title of the page
            else
            {
                $name = get_bloginfo('name');
            }

            return $name;
        }

        function getProductDecription($metadata, $pageId)
        {
            // Set custom field on page called 'name' to name of the product or whatever you like
            if (isset($metadata['description'][0]) and !empty($metadata['description'][0]))
            {
                $description = $metadata['description'][0];
            }

            // If name isn't set, default is the title of the page
            else
            {
                $description = get_the_title($pageId);
            }

            return $description;
        }

        /**
         * Creates orders API data
         **/
        function getOrderCreationData($orderID, $amount)
        {
            $data = array(
                'order_id'         => $orderID,
                'amount'          => $amount,
                'currency'        => 'INR',
                'payment_capture' => ($this->paymentAction === 'authorize') ? 0 : 1
            );

            return $data;
        }

        /**
         * This method is used to verify the signature given by Tpay's Order's API
         **/
        function wpCheckTpayResponse()
        {
            $attributes = $this->getPostAttributes();

            if (!empty($attributes))
            {
                $amount = isset($_SESSION['tpay_QP_amount']) ? round((float) $_SESSION['tpay_QP_amount'], 2) : 0;

                $api = new Api($this->keyID, $this->keySecret);

                $success = true;
                $error = '';

                try
                {
                    $api->utility->verifyPaymentSignature($attributes);
                }
                catch(Exception $e)
                {
                    $success = false;
                    $error = 'Wordpress Error: ' . $e->getMessage();
                }

                if ($success === true)
                {
                    $this->message = "Thank you for shopping with us. Your account has been charged and your transaction is successful. We will be processing your order soon."
                    . "<br><br>" . "Transaction ID : " . esc_html($attributes['tpay_payment_id']) . "<br><br>" . "Order Amount: ₹" . number_format($amount, 2);
                }
                else
                {
                    $this->message = 'Thank you for shopping with us. However, the payment failed. ' . esc_html($error);
                }

                echo ($this->message);
                exit;
            }
        }

        protected function getPostAttributes()
        {
            if (isset($_POST['tpay_QP_form_submit']))
            {
                return array(
                    'tpay_payment_id' => sanitize_text_field($_POST['tpay_payment_id'] ?? ''),
                    'tpay_order_id'   => (string) ($_SESSION['tpay_QP_order_id'] ?? ''),
                    'tpay_signature'  => sanitize_text_field($_POST['tpay_signature'] ?? '')
                );
            }

            return array();
        }
    }

    return new WP_Tpay();
}
