<?php


namespace app\common\model\service;

use app\common\model\db\MembershipCard;
use think\Exception;

/**
 * 平台会员卡
 * @package app\common\model\service
 */
class MembershipCardService
{
    public $membershipCardMod = null;

    public function __construct()
    {
        $this->membershipCardMod = new MembershipCard();
    }

    /**
     * 获取平台会员卡详细信息
     * @author: 张涛
     * @date: 2020/12/22
     */
    public function getDetail()
    {
        $card = $this->membershipCardMod->where('status', '=', 1)->findOrEmpty()->toArray();
        if (empty($card)) {
            throw new Exception('平台会员卡已关闭');
        }
        $cardDiscount = round($card['price'] * 10 / $card['old_price'], 2);
        $rs = [
            'card_name' => $card['card_name'],
            'price' => get_format_number($card['price']),
            'old_price' => get_format_number($card['old_price']),
            'discount_txt' => $cardDiscount > 0 ? sprintf('%s折优惠', $cardDiscount) : '1折起优惠',
            'share_title' => $card['share_title'] ?: $card['card_name'],
            'share_sub_title' => $card['share_sub_title'],
            'share_image' => replace_file_domain($card['share_image'] ?: cfg('wechat_share_img')),
            'days' => $card['days'],
            'note' => sprintf('开通后，以上优惠在%d日内使用有效，可以累加购买', $card['days']),
        ];
        $discount = [];
        $defaultShareSubArr = [];
        $businessType = cfg('shop_alias_name') ?: '外卖';
        if ($card['discount_type'] & 1) {
            //优惠券
            $discount[] = [
                'tag' => sprintf('特权%s', count($discount) + 1),
                'title' => sprintf('购买后，享受%s元红包', get_format_number($card['coupon_num'] * $card['coupon_price'])),
                'sub_title' => sprintf('%s红包', $businessType),
                'cost' => get_format_number($card['coupon_num'] * $card['coupon_price']),
                'price' => get_format_number($card['coupon_price']),
                'num' => $card['coupon_num'],
                'use_instruction' => $card['coupon_order_price'] > 0 ? sprintf('满%s元可用', get_format_number($card['coupon_order_price'])) : '无门槛'
            ];
            $defaultShareSubArr[] = sprintf('%d张优惠券', $card['coupon_num']);
        }
        if ($card['discount_type'] & 2) {
            //平台配送费
            $discount[] = [
                'tag' => sprintf('特权%s', count($discount) + 1),
                'title' => sprintf('购买后，享受%d次平台配送费立减机会', $card['deliver_num']),
                'sub_title' => sprintf('%s业务%d次平台配送费立减机会', $businessType, $card['deliver_num']),
                'cost' => get_format_number($card['deliver_num'] * $card['deliver_price']),
                'price' => get_format_number($card['deliver_price']),
                'num' => $card['deliver_num'],
                'use_instruction' => '配送费立减'
            ];
            $defaultShareSubArr[] = sprintf('%d次配送立减机会', $card['deliver_num']);
        }

        if(empty($rs['share_sub_title'])){
            $rs['share_sub_title'] = '内含'.implode($defaultShareSubArr,'与');
        }
        $rs['list'] = $discount;
        return $rs;
    }

    /**
     * 获取一条记录
     * @author: 张涛
     * @date: 2020/12/22
     */
    public function getOne($where = [], $fields = '*')
    {
        return $this->membershipCardMod->where($where)->field($fields)->findOrEmpty()->toArray();
    }

}