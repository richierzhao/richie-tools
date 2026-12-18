<?php

/**
 * 饿了么蜂鸟配送订单状态变更回调
 * @author 张涛
 * @date 2020/07/01
 */
class EleDeliveryAction extends BaseAction
{
    public function notify()
    {
        $jsonData = file_get_contents("php://input");
        $result = json_decode($jsonData, true);
        $callbackData = isset($result['data']) ? json_decode(urldecode($result['data']), true) : [];

        $shopOrderDB = D('Shop_order');
        $orderLogDB = D('Shop_order_log');
        $orderStatus = $callbackData['order_status'];
        $partnerOrderCode = $callbackData['partner_order_code'];
        $pushTime = $callbackData['push_time'];

        if ($order = $shopOrderDB->where(['real_orderid' => $partnerOrderCode])->find()) {
            if (in_array($order['status'], array(2, 3, 4, 5))) {
                return false;
            }
            $orderId = $order['order_id'];
            $deliverInfo = ['name' => $callbackData['carrier_driver_name'] ?? '', 'phone' => $callbackData['carrier_driver_phone'] ?? ''];
            switch ($orderStatus) {
                case 1:
                    //系统已接单
                    break;
                case 20:
                    //已分配骑手
                    $shopOrderDB->where(['order_id' => $orderId])->save(['order_status' => 2, 'last_time' => $pushTime, 'deliver_info' => serialize($deliverInfo)]);
                    $orderLogDB->add_log(['order_id' => $orderId, 'status' => 3, 'name' => $deliverInfo['name'], 'phone' => $deliverInfo['phone']]);
                    break;
                case 80:
                    //骑手已到店
                    break;
                case 2:
                    //配送中
                    $shopOrderDB->where(['order_id' => $orderId])->save(['order_status' => 3]);
                    $orderLogDB->add_log(['order_id' => $orderId, 'status' => 4, 'name' => $deliverInfo['name'], 'phone' => $deliverInfo['phone']]);
                    break;
                case 3:
                    //已送达
                    if ($result = $shopOrderDB->where(['order_id' => $orderId])->save(['order_status' => 5, 'status' => 2, 'last_time' => $pushTime])) {
                        D('Pick_order')->where(['store_id' => $order['store_id'], 'order_id' => $orderId])->save(['status' => 4]);
                        $shopOrderDB->shop_notice($order);
                        $orderLogDB->add_log(['order_id' => $orderId, 'status' => 6, 'name' => $deliverInfo['name'], 'phone' => $deliverInfo['phone']]);
                        //检查含有称重商品的订单，是否需要部分退款
                        if ($this->config['is_open_shop_weigh'] == 1 && $order['is_weight'] == 1) {
                            D('Shop_order')->checkWeightOrder($order);
                        }
                    }
                    break;
                case 5:
                    //系统拒单/配送异常
                    break;
            }
        }
    }
}