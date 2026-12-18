<?php
/**
 * 店员扫码
 * Author: hengtingmei
 * Date Time: 2020/12/10 10:13
 */

namespace app\storestaff\model\service;
use app\merchant\model\db\CardNewDepositGoods;
use app\merchant\model\db\CardNewDepositGoodsBindUser;
use app\merchant\model\service\order\TmpPayidService;
use token\Token;

class ScanService {
    /**
     * 首页扫码
     * @param $param array
     * Author: hengtingmei
     * @return array
     */
    public function indexScan($param, $staffUser){
        $code = $param['code'] ?? '';//	扫码获得的数据

        $returnArr = [
            'operate_type' => 'url',
            'url' => '',
        ];

        if(empty($code)){
            throw new \think\Exception(L_('您扫描的内容暂时无法识别'),1003);
        }

        if (stripos($code,'shop') !== false && stripos($code,'&') === false){
            //店员扫用户支付成功页面进来
            $data = explode('_',$code);
            $orderId = $data[1];
            $returnArr['url'] = cfg('site_url').'/packapp/storestaff/shop_detail.html?order_id='.$orderId;
            // 跳转小程序
            $appVersion = request()->param('app_version') ?? '';
            if($appVersion >= '30200'){
                $returnArr['url'] = 'pages/shop/order/orderSearch';
                $returnArr['operate_type'] = 'miniapp';
                // 设备id
                $deviceId = request()->param('Device-Id') ?? '';
                // 获得老店员app ticket
                $ticket = Token::createToken($staffUser['id']);
                $params = [
                    'device_id' => $deviceId,
                    'order_id' => $orderId,
                    'ticket' => $ticket,
                    'domain' => cfg('site_url'),
                ];
                $returnArr['app_data'] = [
                    'appid' => '__UNI__8799035',
                    'path' => 'pages/shop/order/orderSearch',
                    'arguments' => json_encode($params),
                ];
            }
        }elseif(stripos($code,'scenic') !== false && stripos($code,'&') === false){
            // 店员扫景区订单
            $data = explode('_',$code);
            $scenic_order_id = $data[1];
            $returnArr['url'] = cfg('site_url').'/packapp/storestaff/ticket_order_details.html?order_id='.$scenic_order_id;
        } else if (stripos($code,'deposit') !== false) {//商品寄存核销业务
            $returnArr['operate_type'] = 'deposit';
            $data = (new CardNewDepositGoodsBindUser())->where(['number' => $code, 'is_del' => 0])->find();
            if (empty($data)) {
                throw new \think\Exception(L_('该商品不存在'),1003);
            }
            if ($data['start_time'] > time()) {
                throw new \think\Exception(L_('该商品未开始'),1003);
            }
            if ($data['end_time'] + 86400 <= time()) {
                throw new \think\Exception(L_('该商品已结束'),1003);
            }
            $data['real_num'] = $data['num'] - $data['use_num'];//未使用数量
            if ($data['real_num'] <= 0) {
                throw new \think\Exception(L_('该商品已全部核销'),1003);
            }
            $goodsData = (new CardNewDepositGoods())->where(['goods_id' => $data['goods_id']])->field('name as goods_name,image')->find();
            $returnArr['data'] = [
                'id'         => $data['id'],
                'start_time' => date('Y.m.d', $data['start_time']),
                'end_time'   => date('Y.m.d', $data['end_time']),
                'real_num'   => $data['real_num'],
                'image'      => !empty($goodsData['image']) ? replace_file_domain($goodsData['image']) : '',
                'goods_name' => $goodsData['goods_name'] ?? '',
            ];
        } elseif(strlen($code) == 14) {
            // 用户支付码
            $payInfo = (new TmpPayidService())->scanPayidCheck($code);
            if($payInfo && $payInfo['uid'] > 0){
                $returnArr['url'] = cfg('site_url').'/packapp/storestaff/tcashier_set.html?uid='.$payInfo['uid'].'&from_scan=1&payid='.$payInfo['payid'];
            }
        } elseif (strlen($code) == 21 || strlen($code)  == 22) {
            //扫码核销商城自提订单
            $typeKey = substr($code, 0, 1);
            if ($typeKey == 1) {
                $orderId = substr($code, 1);
                $returnArr['url'] = cfg('site_url') . '/packapp/storestaff/mall_detail.html?order_id=' . $orderId;
            }
        } else {
            if(stripos($code,'http://') !== 0 && stripos($code,'https://') !== 0){
                $strArr = explode(',', $code);
                if(count($strArr) == 2){
                    $barCode = $strArr[1];
                }else{
                    $barCode = $code;
                }

                if(strlen($barCode) == 13){
                    $returnArr['url'] = cfg('site_url').'/packapp/storestaff/retail.html';
                }else{
                    throw new \think\Exception(L_('您扫描的内容暂时无法识别'),1003);
                }
            }else {
                // 扫描网址二维码
                $parseUrl = parse_url($code);

                if(!isset($parseUrl['query'])){
                    // 不带参数返回错误
                    throw new \think\Exception(L_('您扫描的内容暂时无法识别'),1003);
                }

                // 处理参数
                $parseUrl = convert_url_query($parseUrl['query']);

                if ($parseUrl['a'] != 'group_qrcode' || $parseUrl['id']  == '' || $parseUrl['c']  != 'Storestaff') {
                    throw new \think\Exception(L_('您扫描的内容不是有效的X1验证二维码', cfg('group_alias_name')));
                } else {
                    if(isset($parseUrl['is_group_combine']) && $parseUrl['is_group_combine'] == 1 && isset($parseUrl['order_id'])){
                        // 团购优惠组合 跳至团购列表进行处理
                        $returnArr['url'] = cfg('site_url').'/packapp/storestaff/group_list.html?group_pass=' . $parseUrl['id'] . '&from=scan&order_id=' . $parseUrl['order_id'];
                    }elseif ($parseUrl['a'] == 'group_qrcode' && isset($parseUrl['order_id'])) {
                        $returnArr['url'] = cfg('site_url').'/packapp/storestaff/group_detail.html?order_id=' . $parseUrl['order_id'] . '&from=scan';
                    }
                }
            }
        }
        return $returnArr;
    }


}