<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whatsapp_model extends CI_Model {

    // Cheerio API config
    private $cheerio_templete_url = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/template/send';
    private $cheerio_direct_url = 'https://pre-prod.cheerio.in/direct-apis/v1/whatsapp/direct/send';
    private $cheerio_token = '4ea57614e974b97e724d97a95866a1dd23304f7c524a0f9c3fd9a0b31a8716e6';
    
    // Helper method to format money
    private function formatMoney($number) {
        if (!is_numeric($number)) {
            $number = 0;
        }
        return number_format((float)$number, 2, '.', ',');
    }

    public function send_cheerio_templete($phone, $template_name, $params = [],$order_id, $type = null) {
        // Format template parameters
        $body_parameters = [];
        foreach ($params as $text) {
            $body_parameters[] = [
                "type" => "text",
                "text" => $text
            ];
        }

        // Final payload
        $payload = [
            "to" => $phone, // Dynamic phone number
            "data" => [
                "name" => $template_name, // Dynamic template name
                "language" => [
                    "code" => "en"
                ],
                "components" => [
                    [
                        "type" => "body",
                        "parameters" => $body_parameters // Dynamic parameters
                    ]
                ]
            ]
        ];
     
        return $this->_make_curl_request($type, $payload,$order_id);
    }

    public function get_order_and_items($order_id) {
        // Get order data first
        $this->db->select('*');
        $this->db->from('orders');
        $this->db->where('id', $order_id);
        $order = $this->db->get()->row();

        if (!$order) {
            return null; // Or handle error as you want
        }

        // Get all items for this order
        $this->db->select('*');
        $this->db->from('order_items');
        $this->db->where('sale_id', $order_id);
        $items = $this->db->get()->result();

        return [
            'order' => $order,
            'items' => $items
        ];
    }
    public function get_full_address($address_id) {
        $this->db->where('id', $address_id);
        $address = $this->db->get('addresses')->row();

        if (!$address) {
            return null;
        }

        $parts = [
            isset($address->address_name) ? $address->address_name : '',
            isset($address->line1) ? $address->line1 : '',
            isset($address->line2) ? $address->line2 : '',
            isset($address->city) ? $address->city : '',
            isset($address->postal_code) ? $address->postal_code : '',
            isset($address->state) ? $address->state : '',
            isset($address->country) ? $address->country : '',
        ];

        // Use classic anonymous function for array_filter in PHP 5.6
        $parts = array_filter($parts, function($val) {
            return !empty($val);
        });

        $full_address = implode(', ', $parts);

        return $full_address;
    }
    public function send_order_whatsapp_message($phone,$order_id,$customer_order_msg_response_flag) {
        $phone = str_replace("+", "", $phone);
        $data = $this->get_order_and_items($order_id);
        if (!$data) {
            return ['status' => 'error', 'message' => 'Order not found'];
        }
       
        $order = $data['order'];
        $this->create_customer($order,$phone);
        $shipping_address_id = isset($order->shipping_address_id) ? $order->shipping_address_id : (isset($order->billing_address_id) ? $order->billing_address_id : null);
        $full_address = $shipping_address_id ? $this->get_full_address($shipping_address_id) : '';

        $items = $data['items'];
        $items_list = [];
        foreach ($items as $item) {
            $product_name = isset($item->product_name) ? $item->product_name : (isset($item->name) ? $item->name : 'Product');
            $quantity = isset($item->quantity) ? $item->quantity : 1;
            $items_list[] = $product_name . ($quantity > 1 ? "({$quantity})" : "");
        }
        $order_id_hash = md5($order->id);
        $delivery_type = isset($order->delivery_type) ? ucfirst(strtolower($order->delivery_type)) : 'Door Delivery';
        $sale_status = isset($order->sale_status) ? ucfirst(strtolower($order->sale_status)) : 'Received';
         
        if ($customer_order_msg_response_flag == 'YES') {
             $params = [
                implode(', ', $items_list), // Items with quantity
                $this->formatMoney(isset($order->total) ? $order->total : (isset($order->grand_total) ? $order->grand_total : 0)), // Total
                isset($order->payment_status) ? ucfirst($order->payment_status) : 'Pending', // Payment Status
                $full_address, // Full address (concatenated)
				base_url("reciept/invoice_reciept/" . $order_id_hash), // Receipt URL
                base_url("webshop/track_order/" . $order_id_hash), // Receipt URL
            ];
             $phone = $phone;
             $template_name = 'order_summary_yess';
             return $this->send_cheerio_direct_massage($phone, $template_name, $params,$order_id);

        }
        if ($customer_order_msg_response_flag == 'NO') {
            $params = [
                base_url("reciept/invoice_reciept/" . $order_id_hash), // Receipt URL
                base_url("webshop/track_order/" . $order_id_hash), // Receipt URL
            ];
             $phone = $phone;
             $template_name = 'order_summary_no';
             return $this->send_cheerio_direct_massage($phone, $template_name, $params,$order_id);

        }
        if ($delivery_type == 'Pickup' && $customer_order_msg_response_flag == 'Ready') {
            $params = [
               
            ];
             $phone = $phone;
             $template_name = 'pickup_ready_msg';
             return $this->send_cheerio_direct_massage($phone, $template_name, $params,$order_id);

        }
        if ($delivery_type == 'Door Delivery' && $customer_order_msg_response_flag == 'Ready') {
            $params = [
               
            ];
             $phone = $phone;
             $template_name = 'delivery_ready_msg';
             return $this->send_cheerio_direct_massage($phone, $template_name, $params,$order_id);

        }
        if ($customer_order_msg_response_flag == 'true') {   
            $params = [
                isset($order->customer) ? $order->customer : 'Customer', // Customer Name
                isset($order->invoice_no) ? $order->invoice_no : $order_id, // Order Number
                isset($order->date) ? date("d-m-Y H:i", strtotime($order->date)) : date("d-m-Y H:i"), // Order Date
            ];
            $phone = $phone;
            $template_name = 'elintom_webshop_order_received_msg_option';
            return $this->send_cheerio_templete($phone, $template_name, $params,$order_id,'templete');
        }else {
            return true;
        }
       
    }
    // Method to get the template name based on order status
    private function get_template_for_status($status) {
        switch ($status) {
            case 'Received':
                return 'elintom_webshop_order_received_msg';
            case 'In Progress':
                return 'order_in_progress_template';
            case 'Ready':
                return 'order_ready_template';
            case 'Dispatch':
                return 'order_dispatched_template';
            default:
                return 'order_generic_template'; // Default template for unknown statuses
        }
    }
    /**
     * Generic cURL POST request to Cheerio API
     */
    private function _make_curl_request($type, $payload,$order_id) {
        if ($type == 'templete') {
            $url = $this->cheerio_templete_url;
        } else {
            $url = $this->cheerio_direct_url;
        }
        $url =  $url;
		 
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'x-api-key: '. $this->cheerio_token
            //'Authorization: Bearer ' . $this->cheerio_token
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($error) {
            return [
                'status' => 'error',
                'message' => $error,
                'order_id' => $order_id
            ];
        }

        return [
            'status' => $http_code === 200 ? 'success' : 'error',
            'http_code' => $http_code,
            'response' => json_decode($response, true)
        ];
    }
    public function create_customer($order,$phone){
        $apiUrl = 'https://pre-prod.cheerio.in/direct-apis/v1/contacts/uploadSingleContact';
        $postData = array(
            'name' => isset($order->customer) ? $order->customer : 'Customer',
            'mobile' => $phone,
            'email' => isset($order->email) ? $order->email : '',
            'customData' => array(
                'order_id' => $order->id,
            ),
            'labels' => array('testaabhas')
        );

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'x-api-key: ' . $this->cheerio_token
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));

        $response = curl_exec($ch);
        $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if (!empty($error)) {
            log_message('error', 'cURL error: ' . $error);
            return false;
        }
        if ($httpcode == 200 || $httpcode == 201) {
            return true;
        } else {
            log_message('error', "API Error (Status $httpcode): $response");
            return false;
        }
    }
    public function send_cheerio_direct_massage($phone, $template_name, $params = [],$order_id) {
        // Format template parameters
        $body_parameters = [];
        foreach ($params as $text) {
            $body_parameters[] = [
                "type" => "text",
                "text" => $text
            ];
        }

       $payload = [
			"to" => $phone,
			"type" => "template",
			"template" => [
				"name" => $template_name,
				"language" => [
					"code" => "en"
				],
				"components" => [
					[
						"type" => "body",
						"parameters" => $body_parameters
					]
				]
			]
		];
     
        // Call API
        return $this->_make_curl_request('send-whatsapp', $payload,$order_id);
    }
    public function send_otp_by_whatsappsss($phone, $otp) {
        $phone = str_replace("+", "", $phone);
        if ($phone && $otp) {
            $message = "Your OTP for login is: {{1}}. Please use this within 10 minutes. Do not share it with anyone.";
            return $this->send_cheerio_direct_whatapp_message($phone, $message);
        }
        return [
            'status' => 'error',
            'message' => 'Invalid phone or OTP.'
        ];
    }
    public function send_cheerio_direct_whatapp_message($phone, $message) {
        $payload = [
            "messaging_product" => "whatsapp",
            "to" => $phone,
            "type" => "text",
            "text" => [
                "body" => $message
            ]
        ];
        return $this->_make_curl_request('direct', $payload, null);
    }
    /////////////////////////////// Create This method for templete massage ///////////////////////////////
     public function send_otp_by_whatsapp($phone, $otp) {
    $phone = str_replace("+", "", $phone);

   if ($phone && $otp) {
        $template_name = "order_status"; // Replace with your actual template name
        $otp = 'this otp: '.$otp; 
        $second_param = "5 minutes."; 
        $params = [$otp, $second_param]; // Send two parameters
        $type = "templete";

        return $this->send_cheerio_templete($phone, $template_name, $params, $order_id = null, $type);
    }

    return [
        'status' => 'error',
        'message' => 'Invalid phone or OTP.'
    ];
}

}