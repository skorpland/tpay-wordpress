<?php

require_once __DIR__.'/../templates/tpay-settings-templates.php';

class TPAY_Settings
{ 
    public function __construct()
    {
        // Creates a new menu page for tpay's settings
        add_action('admin_menu', array($this, 'wordpressTpayAdminSetup'));
        // Initializes display options when admin page is initialized
        add_action('admin_init', array($this, 'displayOptions'));

        $this->template = new TPAY_Templates();
    }

    /**
     * Creating up the settings page for the plug-in on the menu page
    **/
    function wordpressTpayAdminSetup()
    {
    	add_menu_page('Tpay Payment Gateway', 'Tpay', 'manage_options', 'tpay', array($this, 'adminOptions'));
    }

    /**
     * Generates admin page options using Settings API
    **/
    function adminOptions()
    {
        $this->template->adminOptions();
    }

    /**
     * Uses Settings API to create fields
    **/
    function displayOptions()
    {
        $this->template->displayOptions();
    }

    /**
     * Settings page header
    **/        
    function displayHeader()
    {
        $this->template->displayHeader();
    }

    /**
     * Enable field of settings page
    **/
    function displayEnable()
    {
        $this->template->displayEnable();
    }

    /**
     * Title field of settings page
    **/
    function displayTitle()
    {	
        $this->template->displayTitle();
    }

    /**
     * Description field of settings page
    **/
    function displayDescription()
    {
        $this->template->displayDescription();
    }

    /**
     * Key ID field of settings page
    **/
    function displayKeyID()
    {
        $this->template->displayKeyID();
    }

    /**
     * Key secret field of settings page
    **/
    function displayKeySecret()
    {
        $this->template->displayKeySecret();
    }

    /**
     * Payment action field of settings page
    **/
    function displayPaymentAction()
    {
        $this->template->displayPaymentAction();
    }
}