<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Reciept extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();

        // Load WhatsApp model if it exists (for OTP delivery)
        if (file_exists(APPPATH . 'models/Whatsapp_model.php')) {
            $this->load->model('Whatsapp_model');
        }
    }

    /**
     * Trigger WhatsApp OTP message for mobile verification.
     * Example URL: reciept/verify_whatsapp_mobile?code=123456&phone=9876543210
     */
    public function verify_whatsapp_mobile()
    {
        $code  = $this->input->get('code', true);
        $phone = $this->input->get('phone', true);

        if (empty($code) || empty($phone)) {
            show_404();
            return;
        }

        // Normalize phone number (strip spaces and leading +)
        $phone = preg_replace('/\s+/', '', $phone);
        $phone = ltrim($phone, '+');

        // Build a generic OTP message (used for logging/fallback)
        $site_name = (isset($this->Settings) && is_object($this->Settings) && isset($this->Settings->site_name))
            ? $this->Settings->site_name
            : 'Webshop';

        $message = 'Your OTP for order verification at ' . $site_name . ' is ' . $code . '.';

        $sent = false;

        // If WhatsApp model is available, try to send via Cheerio template
        if (isset($this->Whatsapp_model) && method_exists($this->Whatsapp_model, 'send_cheerio_templete')) {
            // Template name should correspond to an approved WhatsApp OTP template
            $template_name = 'otp_verification';
            $params = array($code); // OTP as template parameter

            // order_id is not relevant for OTP; use 0
            $response = $this->Whatsapp_model->send_cheerio_templete($phone, $template_name, $params, 0, 'templete');
            $sent = !empty($response);
        }

        // Fallback: log the OTP if WhatsApp sending didn't succeed
        if (!$sent) {
            log_message(
                'info',
                'verify_whatsapp_mobile OTP ' . $code . ' for ' . $phone .
                ' - WhatsApp send not confirmed. Message: ' . $message
            );
        }

        // Return a simple JSON response so callers don't see a 404/HTML error page
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array(
                'status'  => 'success',
                'message' => 'OTP processing completed'
            )));
    }
}

