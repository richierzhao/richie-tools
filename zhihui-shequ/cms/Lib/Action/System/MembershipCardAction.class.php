<?php

/**
 * 平台会员卡
 */
class MembershipCardAction extends BaseAction
{
    /**
     * 配置页面
     * @author: 张涛
     * @date: 2020/12/18
     */
    public function config()
    {
        $mod = D('Membership_card');
        $config = $mod->find();
        $adminUser = $this->system_session['account'];
        if (IS_POST) {
            if ($config) {
                $id = $config['id'];
                D('Membership_card')->where(['id' => $id])->save($_POST);
                (new Membership_CardModel())->wirte_log(1, $config, $_POST, $adminUser);
            } else {
                $id = D('Membership_card')->add($_POST);
                (new Membership_CardModel())->wirte_log(0, [], $_POST, $adminUser);
            }
            //判断优惠信息是否变更，如果变更，更新平台会员卡关联的平台优惠券ID
            if ($_POST['discount_type'] & 1) {
                $tm = time();
                //默认优惠券截止日期2038年
                $endTime = strtotime('2038-01-01 00:00:01');
                $isEmpty = $config ? false : true;
                $isChangeCouponConfig = ($_POST['card_name'] != $config['card_name']) || ($_POST['days'] != $config['days']) || ($_POST['coupon_price'] != $config['coupon_price']) || ($_POST['coupon_order_price'] != $config['coupon_order_price']) || ($_POST['coupon_cate'] != $config['coupon_cate']);
                if ($isEmpty || $isChangeCouponConfig) {
                    $data = [
                        'name' => $_POST['card_name'],
                        'platform' => serialize(array('wap', 'app', 'weixin','wxapp')),
                        'num' => 10000,
                        'limit' => 1,
                        'status' => 1,
                        'cate_name' => $_POST['coupon_cate'],
                        'add_time' => $tm,
                        'start_time' => $tm,
                        'is_partition' => 1,  //临时也用瓜分券字段，这样其他地方都不用判断了，如果后续有问题再调整
                        'end_time' => $endTime,
                        'get_start_time' => $tm,
                        'get_end_time' => $endTime,
                        'valid_time' => $_POST['days'],
                        'discount' => $_POST['coupon_price'],
                        'order_money' => $_POST['coupon_order_price']
                    ];
                    $couponId = (new System_couponModel())->add($data);
                    D('Membership_card')->where(['id' => $id])->save(['coupon_id' => $couponId]);
                }
            }
            $this->success('配置成功');
        } else {
            $this->assign('config', $config);
            $return = D('System_coupon')->cate_platform();
            $this->assign("category", $return['category']);
            $this->display();
        }
    }

    /**
     * 效果数据
     * @author: 张涛
     * @date: 2020/12/21
     */
    public function report()
    {
        $config = D('Membership_card')->find();
        $this->assign('config', $config);
        $this->display();
    }

    /**
     * 效果数据
     * @author: 张涛
     * @date: 2020/12/21
     */
    public function form()
    {
        $days = I('get.days', 0, 'intval');
        $begin_time = strtotime(date('Y-m-d', strtotime("-$days days")));
        $end_time = time();
        $where['create_time'] = [
            ['EGT', $begin_time],
            ['ELT', $end_time]
        ];
        $records = M('Membership_card_user_open_record')->where($where)->field("count(id) AS sale_num, SUM(price) AS sale_price, FROM_UNIXTIME(create_time, '%Y-%m-%d') AS datetime")->group('datetime')->order('datetime DESC')->select();
        if ($records) {
            $date_index_records = array_combine(array_column($records, 'datetime'), $records);
        } else {
            $date_index_records = [];
        }
        $date_lists = [];
        while ($end_time >= $begin_time) {
            $date = date('Y-m-d', $end_time);
            if (isset($date_index_records[$date])) {
                $date_lists[] = $date_index_records[$date];
            } else {
                $date_lists[] = [
                    'sale_num' => 0,
                    'sale_price' => 0,
                    'datetime' => $date
                ];
            }
            $end_time -= 86400;
        }
        $this->assign('date_lists', $date_lists);
        $this->display();
    }

    /**
     * 销售统计
     * @author: 张涛
     * @date: 2021/02/19
     */
    public function saleData()
    {
        $mod = M('Membership_card_user_open_record');
        $days = I('get.days', 0, 'intval');
        $begin_time = strtotime(date('Y-m-d', strtotime("-$days days")));
        $end_time = time();
        $where['create_time'] = [
            ['EGT', $begin_time],
            ['ELT', $end_time]
        ];
        //总订单数
        $totalOrderCount = $mod->count();
        $orderCount = $mod->where($where)->count();

        //实付金额
        $totalOrderPrice = $mod->sum('price');
        $orderPrice = $mod->where($where)->sum('price');

        //购卡人数
        $totalUserCount = $mod->count('DISTINCT uid');
        $userCount = $mod->where($where)->count('DISTINCT uid');

        $rs = [
            'currency_symbol' => C('config.Currency_symbol'),
            'order_count' => $orderCount,
            'total_order_count' => $totalOrderCount,
            'order_price' => getFormatNumber($orderPrice),
            'total_order_price' => getFormatNumber($totalOrderPrice),
            'user_count' => $userCount,
            'total_user_count' => $totalUserCount,
            'per_price' => $orderCount > 0 ? getFormatNumber($orderPrice / $orderCount) : 0,
            'total_per_price' => $totalOrderCount > 0 ? getFormatNumber($totalOrderPrice / $totalOrderCount) : 0
        ];
        $this->ajaxReturn($rs);
    }

    /**
     * 平台会员卡变动日志
     * @author: 张涛
     * @date: 2020/12/21
     */
    public function logs()
    {
        $logs = M('Membership_card_log')->order('id DESC')->select();
        $parse_logs = [];
        foreach ($logs as $l) {
            $data = [
                'time' => date('Y-m-d H:i:s', $l['log_time']),
                'admin_user' => $l['admin_user']
            ];
            if ($l['action'] == 0) {
                $data['action'] = L_('创建活动');
                $data['remark'] = L_('创建了平台会员卡');
            } else if ($l['action'] == 1) {
                $data['action'] = L_('修改活动规则');
                $data['remark'] = L_('编辑了平台会员卡');
            }
            $parse_logs[] = $data;
        }
        $this->assign('parse_logs', $parse_logs);
        $this->display();
    }
}