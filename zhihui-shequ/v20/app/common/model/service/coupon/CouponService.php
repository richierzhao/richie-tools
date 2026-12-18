<?php
namespace app\common\model\service\coupon;
use app\common\model\db\User;
use app\common\model\service\user\UserService;
use SystemSendCouponActivityModel;

class CouponService
{
    /**
     * 弹窗优惠券
     * @author 张涛
     * @date 2020/08/04
     */
    public function sendCoupon()
    {
        $uid =request()->log_uid;
        $page = $this->request->param("page", "", "trim");//页面标志
        $nowActivity = (new SystemSendCouponActivityModel)->getNowActivity($uid,$page);
        if (empty($nowActivity)) {
            return api_output_error(1003, L_('没有活动'));
        } else {
            return api_output(0, $nowActivity);
        }
    }


    public function getNowActivity($uid, $page = '')
    {
        if ($uid > 0) {
            $paidOrderCount =(new UserService())->check_new($uid, 'all');
            $isNew = $paidOrderCount ? 1 : 2;
        } else {
            $isNew = 1;
        }

        $today = date('Y-m-d');
        $where = [
            'send_type' => $isNew,
            'is_del' => 0,
            'status' => 1,
            'start_date' => ['elt', $today],
            'end_date' => ['egt', $today],
        ];
        if ($page == 'plat_index') {
            $where['_string'] = 'show_page&1 = 1';
        } else if ($page == 'shop_index') {
            $where['_string'] = 'show_page&2 = 2';
        }else if ($page == 'mall_index') {//商城券
            $where['_string'] = 'show_page&3 = 3';
        } else if ($page == 'all') {
            //$where['_string'] = 'show_page&3 = 3';
        } else {
            return [];
        }
        $activity = $this->where($where)->order('id DESC')->find();
        if (empty($activity)) {
            return [];
        }
        $fields = "s.*";
        $fields .= ",plat.img AS plat_img,plat.is_discount AS plat_is_discount,plat.coupon_id as plat_coupon_id,plat.name AS plat_name,plat.order_money AS plat_order_money,plat.discount_value AS plat_discount_value,plat.discount AS plat_discount,plat.start_time AS plat_start_time,plat.end_time AS plat_end_time,plat.platform AS plat_platform,plat.cate_name AS plat_cate_name,plat.is_privileged AS plat_is_privileged,plat.is_hide AS plat_is_hide,plat.allow_sign AS plat_allow_sign,plat.allow_gift AS plat_allow_gift,plat.allow_im_get AS plat_allow_im_get,plat.allow_new AS plat_allow_new,plat.is_vip_level AS plat_is_vip_level,plat.status AS plat_status,plat.num AS plt_num,plat.`limit` AS plat_limit,plat.use_type AS plat_use_type";
        $fields .= ",mer.mer_id,mer.store_id,mer.img AS mer_img,mer.is_discount AS mer_is_discount,mer.coupon_id as mer_coupon_id,mer.name AS mer_name,mer.order_money AS mer_order_money,mer.discount_value AS mer_discount_value,mer.discount AS mer_discount,mer.start_time AS mer_start_time,mer.end_time AS mer_end_time,mer.platform AS mer_platform,mer.cate_name AS mer_cate_name,mer.allow_new AS mer_allow_new,mer.allow_im_get AS mer_allow_im_get,mer.is_live AS mer_is_live,mer.status AS mer_status,mer.num AS mer_num,mer.`limit` AS mer_limit";

        $setting = M('System_send_coupon_activity_setting')->alias('s')
            ->join(C('DB_PREFIX') . 'system_coupon AS plat ON s.coupon_id = plat.coupon_id AND s.coupon_type="plat"')
            ->join(C('DB_PREFIX') . 'card_new_coupon AS mer ON s.coupon_id = mer.coupon_id AND s.coupon_type="mer"')
            ->field($fields)
            ->where(['s.aid' => $activity['id']])
            ->select();
        $coupon = [];
        $logMod = M('System_send_coupon_activity_log');
        $getCouponIndex = [];
        if ($uid > 0) {
            $logs = $logMod->where(['uid' => $uid, 'aid' => $activity['id']])->field('concat(`coupon_type`,"_",`coupon_id`) AS couponIndex')->select();
            $getCouponIndex = array_column($logs, 'couponIndex');
        }

        $isAlert = false;
        foreach ($setting as $v) {
            //判断用户领取是否达到上线，是否还有剩余
            if ($v[$v['coupon_type'] . '_status'] == 3) {
                continue;
            }

            $canGetNum = $v[$v['coupon_type'] . '_limit'];
            if ($uid > 0) {
                $maxNum = $v[$v['coupon_type'] . '_limit'];
                if ($v['coupon_type'] == 'mer') {
                    $count = M('Card_new_coupon_hadpull')->where(['coupon_id' => $v['coupon_id'], 'uid' => $uid])->count();
                } else {
                    $count = M('System_coupon_hadpull')->where(['coupon_id' => $v['coupon_id'], 'uid' => $uid])->count();
                }
                if ($count >= $maxNum) {
                    continue;
                }else{
                    $canGetNum = $maxNum - $count;
                }
            }

            $data = [
                'id' => $v['id'],
                'type' => $v['coupon_type'],
                'mer_id' => intval($v['mer_id']),
                'coupon_id' => $v['coupon_id'],
                'coupon_name' => $v[$v['coupon_type'] . '_name'],
                'sub_title' => sprintf('满%s可用', getFormatNumber($v[$v['coupon_type'] . '_order_money'])),
                'coupon_type' => $v[$v['coupon_type'] . '_is_discount'] == 1 ? 2 : 1,
                'discount' => $v[$v['coupon_type'] . '_is_discount'] == 1 ? getFormatNumber($v[$v['coupon_type'] . '_discount_value']) : getFormatNumber($v[$v['coupon_type'] . '_discount']),
                'store_ids' => is_null($v['store_id']) ? '' : $v['store_id'],
                'pic' => replace_file_domain($v[$v['coupon_type'] . '_img']),
            ];
            $storeIds = explode(',', $data['store_ids']);
            if (count($storeIds) > 1) {
                $data['is_multi_store'] = true;
            } else {
                $data['is_multi_store'] = false;
            }

            if ($uid == 0) {
                //未登陆
                $data['is_get'] = false;
                $data['btn_txt'] = '登录领取';
                $isAlert = true;
            } else {
                $data['btn_txt'] = '去使用';
                if (in_array($v['coupon_type'] . '_' . $v['coupon_id'], $getCouponIndex)) {
                    $data['is_get'] = true;
                    continue;
                } else {
                    $isAlert = true;
                    $data['is_get'] = false;
                }
            }

            if ($v['coupon_type'] == 'mer') {
                $data['goto'] = C('config.site_url') . '/packapp/plat/pages/store/storeList?coupon_id=' . $v['coupon_id'];
            } else {
                if($v['plat_cate_name'] == 'village_group') { //跳转 社区团购首页
                    $data['goto'] = C('config.site_url') . '/wap.php?g=Wap&c=Village_group&a=index';
                } else {
                    if($v['plat_use_type'] == 1) {
                        $store_ids =  M('System_coupon_store')->field('store_id')->where(['coupon_id'=>$v['coupon_id']])->select();
                        if(count($store_ids) == 1) { //单店铺
                            $data['goto'] = C('config.site_url') . '/packapp/plat/pages/store/homePage?store_id='.$store_ids[0]['store_id'];
                        } else { //多店铺
                            $data['goto'] = C('config.site_url') . '/packapp/plat/pages/store/storeList?coupon_id='.$v['coupon_id'].'&coupon_type=system';
                        }
                    } else {
                        $data['goto'] = C('config.site_url') . '/packapp/plat/pages/store/storeList?coupon_id='.$v['coupon_id'].'&coupon_type=system';
                    }
                }
            }
            for ($i = 0; $i < $canGetNum; $i++) {
                $coupon[] = $data;
            }

        }

        empty($activity['color']) && $activity['color'] = '#FFFFFF';
        empty($activity['background_color']) && $activity['background_color'] = '#E13924';
        empty($activity['background_pic']) && $activity['background_pic'] = C('config.site_url') . '/static/default_background_send_coupon.png';

        $rs = [
            'is_alert'=>$isAlert,
            'activity_id' => $activity['id'],
            'title' => $activity['title'],
            'color' => stripos($activity['color'], 'rgb') !== false ? RGBToHex($activity['color']) : $activity['color'],
            'background_pic' => replace_file_domain($activity['background_pic']),
            'background_color' => stripos($activity['background_color'], 'rgb') !== false ? RGBToHex($activity['background_color']) : $activity['background_color'],
            'coupon_lists' => $coupon
        ];
        return $rs;
    }
}