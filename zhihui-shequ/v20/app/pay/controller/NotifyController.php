<?php
/**
 * 支付异步通知地址
 */
declare (strict_types = 1);

namespace app\pay\controller;

use app\pay\model\service\PayService;
use think\facade\Db;

class NotifyController
{
    /**
     * 微信官方接口 异步通知
     * @return [type] [description]
     */
    public function wechat()
    {
        //1、获取order_no（本系统的支付单号）
        $input = file_get_contents("php://input");
        $array_data = json_decode(json_encode(simplexml_load_string($input, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
        if($array_data && $array_data['out_trade_no']){
            try {
                $pay_service = new PayService;
                $notice = $pay_service->notice($array_data['out_trade_no']);
            } catch (\Exception $e) {
                exit('<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA['.$e->getMessage().']]></return_msg></xml>');
            }   
            //调用业务方service  after_pay
            if($notice['after_pay']){
                $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
            }

            exit('<xml><return_code><![CDATA[SUCCESS]]></return_code></xml>');
        }
        else{
            exit('<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[未获取到支付单号]]></return_msg></xml>');
        }    	
    }

    /**
     * 支付宝官方接口 异步通知
     * @return [type] [description]
     */
    public function alipay()
    {
        //1、获取order_no（本系统的支付单号）
        $out_trade_no = request()->param('out_trade_no');
        if($out_trade_no){
            try {
                $pay_service = new PayService;
                $notice = $pay_service->notice($out_trade_no);
            } catch (\Exception $e) {
                exit($e->getMessage());
            }   
            //调用业务方service  after_pay
            if($notice['after_pay']){
                $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
            }

            exit('success');
        }
    }

    /**
     * 随行付 异步通知
     * @return [type] [description]
     */
    public function tianque()
    {
        //1、获取order_no（本系统的支付单号）
        $data = file_get_contents("php://input");
        $param = $data ? json_decode($data, true) : [];
        $out_trade_no = $param['ordNo'] ?? '';
        if($out_trade_no){
            try {
                $pay_service = new PayService;
                $notice = $pay_service->notice($out_trade_no);
            } catch (\Exception $e) {
                exit($e->getMessage());
            }   
            //调用业务方service  after_pay
            if($notice['after_pay']){
                $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
            }

            echo json_encode(['code' => "success", 'msg' => '成功']);
            exit;
        }
    }

    /**
     * 银联 异步通知
     * @return [type] [description]
     */
    public function chinaums()
    {
        //1、获取order_no（本系统的支付单号）
        $out_trade_no = request()->param('merOrderId');
        $out_trade_no = str_replace(cfg('chinaums_msgsrcid'), '', $out_trade_no);
        fdump_sql(request()->param(), 'chinaums_notice');
        if($out_trade_no){
            try {
                $pay_service = new PayService;
                $notice = $pay_service->notice($out_trade_no);
            } catch (\Exception $e) {
                exit($e->getMessage());
            }   
            //调用业务方service  after_pay
            if($notice['after_pay']){
                $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
            }

            echo json_encode(['code' => "success", 'msg' => '成功']);
            exit;
        }
    }

    /**
     * 平台低费率异步通知
     * @return [type] [description]
     */
    public function wftpay(){
        //1、获取order_no（本系统的支付单号）
        $notice_data = file_get_contents("php://input");
        $array_data = json_decode(json_encode(simplexml_load_string($notice_data, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
        $out_trade_no = $array_data['out_trade_no'] ?? '';
        if($out_trade_no){
            try {
                $pay_service = new PayService;
                $notice = $pay_service->notice($out_trade_no);
            } catch (\Exception $e) {
                exit($e->getMessage());
            }   
            //调用业务方service  after_pay
            if($notice['after_pay']){
                $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
            }

            echo json_encode(['code' => "success", 'msg' => '成功']);
            exit;
        }
    }

    /**
     * 四川农银 异步通知
     * @return [type] [description]
     */
    public function scrcu()
    {
        //1、获取order_no（本系统的支付单号）
		$data = Db::name('Scrcu_record')->order("id asc")->where([['add_time', '>=',  time()-300], ['over', '=', 0],['order_type', '=', 'pay_order_info']])->limit(20)->select();
		if (empty($data) || !isset($data[0])){
            $data = Db::name('Scrcu_record')->order("id asc")->where([['limit', '=', 0], ['over', '=', 0],['order_type', '=', 'pay_order_info']])->limit(20)->select();
        }
		if(!empty($data)){
			foreach ($data as $key => $value) {
                try {
                    $pay_service = new PayService;
                    request()->orderid = $value['order_number'];
                    $notice = $pay_service->notice($value['order_number']);
                    Db::name('Scrcu_record')->where(['id'=>$value['id']])->data(['over'=>1,'over_time' => time()])->save();
                } catch (\Exception $e) { 
                    Db::name('Scrcu_record')->where(['id'=>$value['id']])->data(['limit'=>$value['limit']+1])->save();
                }

                //调用业务方service  after_pay
                if($notice['after_pay']){
                    $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
                }
			}
		}

        echo json_encode(['code' => "success", 'msg' => '成功']);
       
    }

    /**
     * 环球汇通聚合支付 异步通知
     * @return [type] [description]
     */
    public function hqpay()
    {
        //1、获取order_no（本系统的支付单号）
        $data  = file_get_contents("php://input");
        $param = $data ? json_decode($data, true) : [];
        $out_trade_no = $param['outTradeNo'] ?? '';
        if ($out_trade_no) {
            try {
                $pay_service = new PayService;
                request()->orderid = $out_trade_no;
                $notice = $pay_service->notice($out_trade_no);
            } catch (\Exception $e) {
                exit($e->getMessage());
            }
            //调用业务方service  after_pay
            if ($notice['after_pay']) {
                $notice['extra']['fundBills'] = !empty($param['fundBills']) ? $param['fundBills'] : 'hqpay';
                $pay_service->afterPay($notice['business'], $notice['business_order_id'], $notice['extra']);
            }
            echo json_encode(['code' => "success", 'msg' => '成功']);
            exit;
        }
    }

    /**
     * 环球汇通聚合支付 退款异步通知
     * @return [type] [description]
     */
    public function hqpay_refund()
    {
        $data  = file_get_contents("php://input");
        $param = $data ? json_decode($data, true) : [];
        fdump($param, 'hqpay_refund', 1);
    }

}
