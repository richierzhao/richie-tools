<?php
/**
 * Created by PhpStorm.
 * 交易汇总
 * User: wanzy
 * DateTime: 2021/11/16 14:56
 */
namespace app\community\model\service;

use app\community\model\db\HouseNewPayOrder;
use app\community\model\service\HousePropertyDigitService;

class HouseNewTransactionSummaryService
{

    public function HouseFeeSummaryList($where=[],$village_id=0,$property_id=0,$page=1,$limit=10) {
        $db_house_new_pay_order = new HouseNewPayOrder();
        $whereAll = [];
        if ($village_id) {
            $where[] = ['village_id','=',$village_id];
            $whereAll[] = ['village_id','=',$village_id];
        } elseif ($property_id) {
            $where[] = ['property_id','=',$property_id];
            $whereAll[] = ['property_id','=',$property_id];
        }
        $db_house_property_digit_service = new HousePropertyDigitService();
        $digit_info = $db_house_property_digit_service->get_one_digit(['property_id'=>$property_id]);
        if (isset($digit_info['other_digit']) && isset($digit_info['type'])) {
            $other_digit = $digit_info['other_digit'];
            $type = $digit_info['type'];
        } else {
            $other_digit = 2;
            $type = 1;
        }
        $where[] = ['is_paid','=',1];
        $where[] = ['is_discard','=',1];
        $whereAll[] = ['is_paid','=',1];
        $whereAll[] = ['is_discard','=',1];
        $field="uid,name,phone,sum(ROUND(total_money,{$other_digit})) as summaryTotalMoney,sum(ROUND(pay_money,{$other_digit})) as summaryPayMoney,sum(ROUND(refund_money,{$other_digit})) as summaryRefundMoney,village_id,room_id";

        $listCount = $db_house_new_pay_order->HouseFeeSummaryList($where,'uid,name','room_id',0);
        $count = count($listCount);
        $list = $db_house_new_pay_order->HouseFeeSummaryList($where,$field,'room_id',$page,$limit);
        if ($village_id) {
            $summaryInfo = $db_house_new_pay_order->HouseFeeSummaryList($whereAll,$field,'village_id',0);
            $searchSummaryInfo = $db_house_new_pay_order->HouseFeeSummaryList($where,$field,'village_id',0);
        } elseif ($property_id) {
            $summaryInfo = $db_house_new_pay_order->HouseFeeSummaryList($whereAll,$field,'property_id',0);
            $searchSummaryInfo = $db_house_new_pay_order->HouseFeeSummaryList($where,$field,'village_id',0);
        } else {
            $summaryInfo = [];
            $searchSummaryInfo = [];
        }
        if (!empty($summaryInfo)) {
            $summaryInfo = $summaryInfo->toArray();
            $summaryInfo = reset($summaryInfo);
        }
        if (!empty($searchSummaryInfo)) {
            $searchSummaryInfo = $searchSummaryInfo->toArray();
            $searchSummaryInfo = reset($searchSummaryInfo);
        }
        if (!empty($list)) {
            $list = $list->toArray();
        }
        if (!empty($list)) {
            $service_house_village_user_vacancy = new HouseVillageUserVacancyService();
            $service_house_village = new HouseVillageService();
            foreach ($list as &$item) {
                if (isset($item['summaryTotalMoney'])) {
                    $item['summaryTotalMoney'] = $this->formatNumberFunction($item['summaryTotalMoney'],$other_digit,$type);
                }
                if (isset($item['summaryPayMoney'])) {
                    $item['summaryPayMoney'] = $this->formatNumberFunction($item['summaryPayMoney'],$other_digit,$type);
                }
                if (isset($item['summaryRefundMoney'])) {
                    $item['summaryRefundMoney'] = $this->formatNumberFunction($item['summaryRefundMoney'],$other_digit,$type);
                }
                if (isset($item['summaryTotalMoney']) && $item['summaryTotalMoney'] > 0) {
                    $item['summaryMoneyRate'] = ($item['summaryPayMoney']/$item['summaryTotalMoney'])*100;
                    $item['summaryMoneyRate'] = $this->formatNumberFunction($item['summaryMoneyRate'],$other_digit,$type) . '%';
                }
                $vacancy_info = $service_house_village_user_vacancy->getUserVacancyInfo(['pigcms_id' => $item['room_id']], 'single_id,floor_id,layer_id,village_id');
                if ($vacancy_info) {
                    $address = $service_house_village->getSingleFloorRoom($vacancy_info['single_id'], $vacancy_info['floor_id'], $vacancy_info['layer_id'], $item['room_id'], $vacancy_info['village_id']);
                } else {
                    $address = '';
                }
                if (!$item['name']) {
                    $item['name'] = '-';
                }
                if (!$item['phone']) {
                    $item['phone'] = '-';
                }
                $item['address'] = $address;
                $item['vacancy_info'] = $vacancy_info;
            }
            if (isset($searchSummaryInfo['summaryTotalMoney'])) {
                $searchSummaryInfo['summaryTotalMoney'] = $this->formatNumberFunction($searchSummaryInfo['summaryTotalMoney'],$other_digit,$type);
            }
            if (isset($searchSummaryInfo['summaryPayMoney'])) {
                $searchSummaryInfo['summaryPayMoney'] = $this->formatNumberFunction($searchSummaryInfo['summaryPayMoney'],$other_digit,$type);
            }
            if (isset($searchSummaryInfo['summaryRefundMoney'])) {
                $searchSummaryInfo['summaryRefundMoney'] = $this->formatNumberFunction($searchSummaryInfo['summaryRefundMoney'],$other_digit,$type);
            }
            if (isset($searchSummaryInfo['summaryTotalMoney']) && $searchSummaryInfo['summaryTotalMoney'] > 0) {
                $searchSummaryInfo['summaryMoneyRate'] = ($searchSummaryInfo['summaryPayMoney']/$searchSummaryInfo['summaryTotalMoney'])*100;
                $searchSummaryInfo['summaryMoneyRate'] = $this->formatNumberFunction($searchSummaryInfo['summaryMoneyRate'],$other_digit,$type). '%';
            } else {
                $searchSummaryInfo['summaryMoneyRate'] = '0%';
            }

        } else {
            $summaryInfo['summaryTotalMoney'] = $searchSummaryInfo['summaryTotalMoney'] = 0;
            $summaryInfo['summaryPayMoney'] = $searchSummaryInfo['summaryPayMoney'] = 0;
            $summaryInfo['summaryRefundMoney'] = $searchSummaryInfo['summaryRefundMoney'] = 0;
            $summaryInfo['summaryMoneyRate'] = $searchSummaryInfo['summaryMoneyRate'] = '0%';
        }
        if (!empty($summaryInfo)) {
            if (isset($summaryInfo['summaryTotalMoney'])) {
                $summaryInfo['summaryTotalMoney'] = $this->formatNumberFunction($summaryInfo['summaryTotalMoney'],$other_digit,$type);
            }
            if (isset($summaryInfo['summaryPayMoney'])) {
                $summaryInfo['summaryPayMoney'] = $this->formatNumberFunction($summaryInfo['summaryPayMoney'],$other_digit,$type);
            }
            if (isset($summaryInfo['summaryRefundMoney'])) {
                $summaryInfo['summaryRefundMoney'] = $this->formatNumberFunction($summaryInfo['summaryRefundMoney'],$other_digit,$type);
            }
            if (isset($summaryInfo['summaryTotalMoney']) && $summaryInfo['summaryTotalMoney'] > 0) {
                $summaryInfo['summaryMoneyRate'] = ($summaryInfo['summaryPayMoney']/$summaryInfo['summaryTotalMoney'])*100;
                $summaryInfo['summaryMoneyRate'] = $this->formatNumberFunction($summaryInfo['summaryMoneyRate'],$other_digit,$type). '%';
            } else {
                $summaryInfo['summaryMoneyRate'] = '0%';
            }
        }

        $data = [];
        $data['summaryInfo'] = $summaryInfo;
        $data['pageSummaryInfo'] = $searchSummaryInfo;
        $data['total_limit'] = $limit;
        $data['list'] = $list;
        $data['count'] = $count?$count:0;
        return $data;
    }

    public function formatNumberFunction($number,$other_digit=2,$type=1) {
        if(function_exists('formatNumber')){
            return formatNumber($number,$other_digit,$type);
        } else {
            return round_number($number);
        }
    }
}