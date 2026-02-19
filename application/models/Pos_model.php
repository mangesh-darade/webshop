<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pos_model extends CI_Model {

    public function __construct() {
        parent::__construct();
    }

    public function getSetting($field_name = null) {
        if ($field_name) {
            $q = $this->db->select($field_name)->get('pos_settings');
        } else {
            $q = $this->db->get('pos_settings');
        }
        if ($q->num_rows() > 0) {
            $data = $q->row();
            if (isset($data->pos_id)) unset($data->pos_id);
            if (isset($data->purchase_code)) unset($data->purchase_code);
            if (isset($data->envato_username)) unset($data->envato_username);
            if (isset($data->version)) unset($data->version);
            if ($field_name) {
                $arrFields = explode(',', $field_name);
                if (count($arrFields) == 1 && isset($data->$field_name)) {
                    return $data->$field_name;
                }
            }
            return $data;
        }
        return (object) array();
    }
}
