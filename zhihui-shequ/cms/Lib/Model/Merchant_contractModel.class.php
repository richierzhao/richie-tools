<?php

/**
 * 商家合同
 */
class Merchant_contractModel extends Model
{
    public function getContractContentByMerid($merId)
    {
        $tm = time();
        //商家
        $nowMerchant = D('Merchant')->where(['mer_id' => $merId])->find();
        $area = D('Area')->where(['area_id' => ['IN', [$nowMerchant['province_id'], $nowMerchant['city_id'], $nowMerchant['area_id']]]])->order('area_type ASC')->getField('area_name', true);
        $nowMerchant['address'] = implode($area, ' ');
        $percentRate = D('Merchant_percent_rate')->where(['mer_id' => $merId])->find();

        //平台
        $fields = ['contract_must_sign', 'contract_second_company', 'contract_second_name', 'contract_second_tel', 'contract_second_address', 'contract_content', 'contract_official_seal'];
        $configs = D('Config_data')->where(['name' => ['IN', $fields]])->select();
        $configs = array_column($configs, 'value', 'name');

        //签署合同
        $signData = $this->where(['mer_id' => $merId])->find();

        $rs = [
            'partner_a' => [
                'name' => $nowMerchant['name'],
                'represent' => $nowMerchant['name'],
                'phone' => $nowMerchant['phone'],
                'address' => $nowMerchant['address'],
                'sign_pic' => $signData['sign_name_base64'] ?? '',
                'date' => date('Y年m月d日', $tm)
            ],
            'partner_b' => [
                'name' => $configs['contract_second_company'] ?? '',
                'represent' => $configs['contract_second_name'] ?? '',
                'phone' => $configs['contract_second_tel'] ?? '',
                'address' => $configs['contract_second_address'] ?? '',
                'sign_pic' => $configs['contract_official_seal'] ? replace_file_domain($configs['contract_official_seal']) : '',
                'date' => date('Y年m月d日', $tm)
            ],
            'rate' => $percentRate['merchant_percent'] > 0 ? $percentRate['merchant_percent'] : 0,
            'contract_content' => $configs['contract_content'] ? htmlspecialchars_decode($configs['contract_content'], ENT_QUOTES) : '',
            'contract_number' => '1000' + $nowMerchant['mer_id'],
            'mer_id' => $merId
        ];
        return $rs;
    }
}