<?php defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {

    function __construct()
    {
        parent::__construct();
        $subdomain = isset($_SERVER['HTTP_HOST']) ? explode('.', $_SERVER['HTTP_HOST'])[0] : 'localhost';
        $this->Customer_assets = $subdomain;
        $this->shopowner = $this->checkusers();
        $this->Settings = $this->site->get_setting();
        if (!$this->Settings || !is_object($this->Settings)) {
            $this->Settings = (object) array('theme' => 'default', 'language' => 'english', 'rtl' => '0', 'active_webshop' => '1', 'pos_type' => '', 'default_currency' => 'USD', 'dateformat' => 1);
        }
        if (method_exists($this->site, 'resetExpirePromos')) {
            $this->site->resetExpirePromos();
        }
        $this->load->model('pos_model');
        if ($this->Settings && $sma_language = $this->input->cookie('sma_language', TRUE)) {
            $this->config->set_item('language', $sma_language);
            $this->lang->load('sma', $sma_language);
            $this->Settings->user_language = $sma_language;
        } elseif ($this->Settings) {
            $this->config->set_item('language', $this->Settings->language);
            $this->lang->load('sma', $this->Settings->language);
            $this->Settings->user_language = $this->Settings->language;
        }
        if ($this->Settings && $rtl_support = $this->input->cookie('sma_rtl_support', TRUE)) {
            $this->Settings->user_rtl = $rtl_support;
        } elseif ($this->Settings) {
            $this->Settings->user_rtl = isset($this->Settings->rtl) ? $this->Settings->rtl : '';
        }
        $this->theme = ($this->Settings && isset($this->Settings->theme)) ? $this->Settings->theme.'/views/' : 'default/views/';
        if ($this->Settings && is_dir(VIEWPATH.$this->Settings->theme.DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR)) {
            $this->data['assets'] = base_url() . 'themes/' . $this->Settings->theme . '/assets/';
        } else {
            $this->data['assets'] = base_url() . 'themes/default/assets/';
        }

        $this->data['Settings'] = $this->Settings;
        $this->data['Shopowner'] = $this->shopowner;

        $this->Customer_url = $this->Customer_url($subdomain);
        $this->data['Customer_assets'] = $this->Customer_url;

        if ($this->Settings && isset($this->Settings->pos_type) && $this->Settings->pos_type == 'restaurant') {
            $this->data['UPSettings'] = $this->db->select('*')->where(['id' => '1'])->get('sma_up_settings')->row();
        }

        $this->pos_settings = $this->pos_model->getSetting();
        $this->data['pos_settings'] = $this->pos_settings;

        $this->loggedIn = $this->sma->logged_in();

        if ($this->loggedIn) {
            $this->default_currency = $this->site->getCurrencyByCode($this->Settings->default_currency);
            $this->data['default_currency'] = $this->default_currency;
            $this->Owner = $this->sma->in_group('owner') ? TRUE : NULL;
            $this->data['Owner'] = $this->Owner;
            $this->Customer = $this->sma->in_group('customer') ? TRUE : NULL;
            $this->data['Customer'] = $this->Customer;
            $this->Supplier = $this->sma->in_group('supplier') ? TRUE : NULL;
            $this->data['Supplier'] = $this->Supplier;
            $this->Admin = $this->sma->in_group('admin') ? TRUE : NULL;
            $this->data['Admin'] = $this->Admin;

            if ($this->Settings && ($sd = $this->site->getDateFormat($this->Settings->dateformat))) {
                $dateFormats = array(
                    'js_sdate' => $sd->js,
                    'php_sdate' => $sd->php,
                    'mysq_sdate' => $sd->sql,
                    'js_ldate' => $sd->js . ' hh:ii',
                    'php_ldate' => $sd->php . ' H:i',
                    'mysql_ldate' => $sd->sql . ' %H:%i'
                );
            } else {
                $dateFormats = array(
                    'js_sdate' => 'mm-dd-yyyy',
                    'php_sdate' => 'm-d-Y',
                    'mysq_sdate' => '%m-%d-%Y',
                    'js_ldate' => 'mm-dd-yyyy hh:ii:ss',
                    'php_ldate' => 'm-d-Y H:i:s',
                    'mysql_ldate' => '%m-%d-%Y %T'
                );
            }
            if (file_exists(APPPATH.'controllers'.DIRECTORY_SEPARATOR.'Pos.php')) {
                if (!defined('POS')) define('POS', 1);
            } else {
                if (!defined('POS')) define('POS', 0);
            }
            if (!$this->Owner && !$this->Admin && method_exists($this->site, 'checkPermissions')) {
                $gp = $this->site->checkPermissions();
                $this->GP = $gp[0];
                $this->data['GP'] = $gp[0];
            } else {
                $this->data['GP'] = NULL;
            }
            $this->dateFormats = $dateFormats;
            $this->data['dateFormats'] = $dateFormats;
            $this->load->language('calendar');
            $this->m = strtolower($this->router->fetch_class());
            $this->v = strtolower($this->router->fetch_method());
            $this->data['m'] = $this->m;
            $this->data['v'] = $this->v;
            $this->data['dt_lang'] = json_encode(lang('datatables_lang'));
            $this->data['dp_lang'] = json_encode(array('days' => array(lang('cal_sunday'), lang('cal_monday'), lang('cal_tuesday'), lang('cal_wednesday'), lang('cal_thursday'), lang('cal_friday'), lang('cal_saturday'), lang('cal_sunday')), 'daysShort' => array(lang('cal_sun'), lang('cal_mon'), lang('cal_tue'), lang('cal_wed'), lang('cal_thu'), lang('cal_fri'), lang('cal_sat'), lang('cal_sun')), 'daysMin' => array(lang('cal_su'), lang('cal_mo'), lang('cal_tu'), lang('cal_we'), lang('cal_th'), lang('cal_fr'), lang('cal_sa'), lang('cal_su')), 'months' => array(lang('cal_january'), lang('cal_february'), lang('cal_march'), lang('cal_april'), lang('cal_may'), lang('cal_june'), lang('cal_july'), lang('cal_august'), lang('cal_september'), lang('cal_october'), lang('cal_november'), lang('cal_december')), 'monthsShort' => array(lang('cal_jan'), lang('cal_feb'), lang('cal_mar'), lang('cal_apr'), lang('cal_may'), lang('cal_jun'), lang('cal_jul'), lang('cal_aug'), lang('cal_sep'), lang('cal_oct'), lang('cal_nov'), lang('cal_dec')), 'today' => lang('today'), 'suffix' => array(), 'meridiem' => array()));
        }
    }

    public function checkusers()
    {
        $user_id = $this->session->userdata('user_id');
        if (!$user_id) {
            return (object) array('group_id' => NULL);
        }
        $this->db->select('group_id');
        $this->db->where('id', $user_id);
        $q = $this->db->get('sma_users');
        if ($q->num_rows() > 0) {
            foreach ($q->result() as $row) {
                return $row;
            }
        }
        return (object) array('group_id' => NULL);
    }

    function page_construct($page, $meta = array(), $data = array()) {
        $meta['message'] = isset($data['message']) ? $data['message'] : $this->session->flashdata('message');
        $meta['error'] = isset($data['error']) ? $data['error'] : $this->session->flashdata('error');
        $meta['warning'] = isset($data['warning']) ? $data['warning'] : $this->session->flashdata('warning');
        $meta['info'] = method_exists($this->site, 'getNotifications') ? $this->site->getNotifications() : array();
        $meta['events'] = method_exists($this->site, 'getUpcomingEvents') ? $this->site->getUpcomingEvents() : array();
        $meta['eshop_due_payment'] = method_exists($this->site, 'getEshopPaymentDueOrder') ? $this->site->getEshopPaymentDueOrder() : 0;
        $meta['ip_address'] = $this->input->ip_address();
        $meta['Owner'] = isset($data['Owner']) ? $data['Owner'] : NULL;
        $meta['Admin'] = isset($data['Admin']) ? $data['Admin'] : NULL;
        $meta['Supplier'] = isset($data['Supplier']) ? $data['Supplier'] : NULL;
        $meta['Customer'] = isset($data['Customer']) ? $data['Customer'] : NULL;
        $meta['Settings'] = isset($data['Settings']) ? $data['Settings'] : $this->Settings;
        $meta['Shopowner'] = isset($data['Shopowner']) && is_object($data['Shopowner']) ? $data['Shopowner']->group_id : NULL;
        $meta['pos_settings'] = isset($data['pos_settings']) ? $data['pos_settings'] : $this->pos_settings;
        $meta['dateFormats'] = isset($data['dateFormats']) ? $data['dateFormats'] : array();
        $meta['assets'] = isset($data['assets']) ? $data['assets'] : $this->data['assets'];
        $meta['GP'] = isset($data['GP']) ? $data['GP'] : NULL;
        $meta['qty_alert_num'] = method_exists($this->site, 'get_total_qty_alerts') ? $this->site->get_total_qty_alerts() : 0;
        $meta['exp_alert_num'] = method_exists($this->site, 'get_expiring_qty_alerts') ? $this->site->get_expiring_qty_alerts() : 0;
        $this->load->view($this->theme . 'header', $meta);
        $this->load->view($this->theme . $page, $data);
        $this->load->view($this->theme . 'footer');
    }

    function page_view($page, $data = array()) {
        $meta['message'] = isset($data['message']) ? $data['message'] : $this->session->flashdata('message');
        $meta['error'] = isset($data['error']) ? $data['error'] : $this->session->flashdata('error');
        $meta['warning'] = isset($data['warning']) ? $data['warning'] : $this->session->flashdata('warning');
        $this->load->view($this->theme . $page, $data);
    }

    function pos_error_log(array $logger) {
    }

    function Customer_url($data) {
        return $data;
    }
}
