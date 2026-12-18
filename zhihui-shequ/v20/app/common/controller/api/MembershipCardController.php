<?php

namespace app\common\controller\api;

use app\common\model\service\MembershipCardOrderService;
use app\common\model\service\MembershipCardService;

class MembershipCardController extends ApiBaseController
{
    /**
     * 平台会员卡优惠券信息
     * @author: 张涛
     * @date: 2020/12/19
     */
    public function detail()
    {
        try {
            $uid = $this->request->log_uid;
            $rs = (new MembershipCardService())->getDetail();
            $rs['kefu']['phone'] = empty(cfg('site_phone')) ? [] : explode(' ', cfg('site_phone'));
            $platKefu = \think\facade\Db::name('merchant_store_kefu')->where('store_id', '=', 0)->where('belong', '=', 'plat')->find();
            $rs['kefu']['url'] = $platKefu ? build_im_chat_url('user_' . $uid, $platKefu['username'], 'user2plat') : '';
            return api_output(0, $rs);
        } catch (\Exception $e) {
            return api_output(1003, [], $e->getMessage());
        }

    }

    /**
     * 保存订单
     * @author: 张涛
     * @date: 2020/12/19
     */
    public function saveOrder()
    {
        $this->checkLogin();
        try {
            $orderId = (new MembershipCardOrderService())->saveOrder($this->request->log_uid);
            return api_output(0, ['order_id' => $orderId, 'type' => 'mcard']);
        } catch (\Exception $e) {
            return api_output(1003, [], $e->getMessage());
        }
    }

    /**
     * 我的购买记录
     * @author: 张涛
     * @date: 2020/12/19
     */
    public function myOrder()
    {
        $this->checkLogin();
        try {
            $param['page'] = $this->request->param('page', 1, 'intval');
            $param['pageSize'] = $this->request->param('pageSize', 20, 'intval');
            $rs = (new MembershipCardOrderService())->myOrder($this->request->log_uid, $param);
            return api_output(0, $rs);
        } catch (\Exception $e) {
            return api_output(1003, [], $e->getMessage());
        }

        $rs = [
            [
                'order_id' => 3,
                'card_name' => '平台优惠会员卡',
                'price' => 30,
                'purchase_date' => '2020.12.19 17:29',
                'expire_date' => '2099.12.19 17:29',
                'status_txt' => '使用中',
                'status' => 1,  //1、使用中  -1：已过期
                'info' => [
                    [
                        'num' => 6,
                        'price' => 5,
                        'type' => '优惠券',
                        'left_num' => 2,
                    ],
                    [
                        'num' => 6,
                        'price' => 5,
                        'type' => '平台配送费立减机会',
                        'left_num' => 2
                    ]
                ]
            ],
            [
                'order_id' => 2,
                'card_name' => '新人专享券',
                'price' => 30,
                'purchase_date' => '2019.12.19 17:29',
                'expire_date' => '2019.12.19 17:29',
                'status_txt' => '已过期',
                'status' => -1,
                'info' => [
                    [
                        'num' => 6,
                        'price' => 5,
                        'type' => '优惠券',
                        'left_num' => 0,
                    ]
                ]
            ],
            [
                'order_id' => 1,
                'card_name' => '新人专享券',
                'price' => 30,
                'purchase_date' => '2019.12.19 17:29',
                'expire_date' => '2019.12.19 17:29',
                'status' => '已过期',
                'info' => [
                    [
                        'num' => 6,
                        'price' => 5,
                        'type' => '平台配送费立减机会',
                        'left_num' => 2
                    ]
                ]
            ]
        ];
        return api_output(0, $rs);
    }
}