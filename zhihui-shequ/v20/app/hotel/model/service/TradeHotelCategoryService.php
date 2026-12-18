<?php
/**
 * 酒店分类
 * Author: 衡婷妹
 * Date Time: 2021/04/28
 */

namespace app\hotel\model\service;

use app\hotel\model\db\TradeHotelCategory;

class TradeHotelCategoryService
{
    public $tradeHotelCategoryModel = null;

    public function __construct()
    {
        $this->tradeHotelCategoryModel = new TradeHotelCategory();
    }

    function getAllList($mer_id,$has_stock=false,$dep_time='',$end_time=''){
	
        $where = [
            'mer_id'=>$mer_id,
            'is_remove'=>'0'
        ];
        $tmp_category_list = $this->getSome($where,true,'cat_fid ASC,cat_sort DESC,cat_id ASC');

		$category_list = array();
		
		if($has_stock){
			$stock_list = $this->getCategoryRoomStock($mer_id,$dep_time,$end_time);
		}

		$tradeHotelImageService = new TradeHotelImageService();
		
		foreach($tmp_category_list as $value){
			if($value['cat_fid'] == '0'){
                if ($value['cat_pic']) {
                    $value['cat_pic_list'] = $tradeHotelImageService->getAllImageByPath($value['cat_pic']);
                } else {
                    $value['cat_pic_list'] = [];
                }
				
				unset($value['cat_pic'],$value['is_remove'],$value['mer_id'],$value['code'],$value['cat_sort'],$value['enter_time'],$value['has_receipt'],$value['has_refund'],$value['refund_hour']);
				
				$category_list[$value['cat_id']] = $value;
			}else{
				if($has_stock){
					$value['stock_num'] = $stock_list[$value['cat_id']]['room'] ?? 0;
					$value['price_txt'] = $stock_list[$value['cat_id']]['price'] ?? "" ;
					$value['discount_price_txt'] = isset($stock_list[$value['cat_id']]['discount_price']) && $stock_list[$value['cat_id']]['discount_price'] ? $stock_list[$value['cat_id']]['discount_price']:0;

				}
				$value['refund_txt'] = $this->getRefundTxt($value['has_refund'],$value['refund_hour'],$value['enter_time']);
				unset($value['is_remove'],$value['cat_pic'],$value['window_info'],$value['floor_info'],$value['room_size'],$value['bed_info'],$value['network_info'],$value['breakfast_info'],$value['code'],$value['cat_sort'],$value['mer_id']);
				$category_list[$value['cat_fid']]['son_list'][] = $value;
			}
		}

		
		if($has_stock){
			foreach($category_list as $key=>$value){
				if(isset($value['son_list']) && is_array($value['son_list'])){
					foreach($value['son_list'] as $k=>$v){
						if($v['price_txt'] && (empty($value['min_price']) || $v['price_txt'] < $value['min_price'])){
							$category_list[$key]['min_price'] = $value['min_price'] = $v['price_txt'];
						}
						// if($v['price_txt'] != $value['min_price']){
						// 	$category_list[$key]['many_min_price'] = true;
						// }

						if($v['stock_num'] && $v['price_txt']){
							$category_list[$key]['has_room'] = true;
							// break;
						}elseif(!$v['stock_num'] && $v['price_txt']){
							$category_list[$key]['has_room'] = false;
						}
					}
				}
			}
		}
		return $category_list;
	}

    function getRefundTxt($has_refund,$refund_hour,$enter_time){
		if($has_refund == 0){
			$has_refund_txt = '任意退';
		}else if($has_refund == 1){
			$has_refund_txt = '不可取消';
		}else{
			$has_refund_txt = '入住时间('.str_replace(':00','点',$enter_time).')前'.$refund_hour.'小时内能退';
			
		}
		return $has_refund_txt;
	}

    function getCategoryRoomStock($mer_id,$dep_time,$end_time){
        $where = [
            ['mer_id', '=', $mer_id],
            ['stock_day', '>=', $dep_time],
            ['stock_day', '<', $end_time],
        ];
		$hotel_stock_list = (new TradeHotelStockService())->getSome($where);
		

		$tmp_arr = array();
		foreach($hotel_stock_list as $key=>$value){
			$tmp_arr[$value['cat_id']][] = $key;
		}
		foreach($tmp_arr as $value){
			// if($)
			if(count($value) < (strtotime($end_time)-strtotime($dep_time))/86400){
				foreach($value as $v){
					unset($hotel_stock_list[$v]);
				}
			}
		}
		$stock_list = array();
		$no_stock_day = array();
		foreach($hotel_stock_list as $value){
			if(!in_array($value['cat_id'],$no_stock_day)){
				if(empty($value['stock'])){
					$stock_list[$value['cat_id']]['room'] = 0;
					$stock_list[$value['cat_id']]['price'] = floatval($value['price']);
					$stock_list[$value['cat_id']]['discount_price'] = floatval($value['discount_price']);
					$no_stock_day[] = $value['cat_id'];
					//break;
				}else{
					if($stock_list[$value['cat_id']]){
						if($stock_list[$value['cat_id']]['room'] > $value['stock']){
							$stock_list[$value['cat_id']]['room'] = $value['stock'];
						}
						if($stock_list[$value['cat_id']]['price'] != $value['price']){
							if($stock_list[$value['cat_id']]['price'] > $value['price']){
								$stock_list[$value['cat_id']]['price'] = floatval($value['price']);
								$stock_list[$value['cat_id']]['discount_price'] = floatval($value['discount_price']);
							}
						}
					}else{
						$stock_list[$value['cat_id']]['room'] = $value['stock'];
						$stock_list[$value['cat_id']]['price'] = floatval($value['price']);
						$stock_list[$value['cat_id']]['discount_price'] = floatval($value['discount_price']);
					}
				}
			}
		}

		return $stock_list;
	}

    /**
     * 添加一条记录
     * @param $data array 数据
     * @return array
     */
    public function add($data)
    {
        $id = $this->tradeHotelCategoryModel->insertGetId($data);
        if (!$id) {
            return false;
        }

        return $id;
    }

    /**
     *批量插入数据
     * @param $data array
     * @return array
     */
    public function addAll($data)
    {
        if (empty($data)) {
            return false;
        }

        try {
            // insertAll方法添加数据成功返回添加成功的条数
            $result = $this->tradeHotelCategoryModel->insertAll($data);
        } catch (\Exception $e) {
            return false;
        }

        return $result;
    }

    /**
     * 更新数据
     * @param $data array
     * @return array
     */
    public function updateThis($where, $data)
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $result = $this->tradeHotelCategoryModel->where($where)->update($data);
        return $result;
    }

    /**
     *获取一条数据
     * @param $where array
     * @return array
     */
    public function getOne($where, $order = [])
    {
        if (empty($where)) {
            return false;
        }

        $result = $this->tradeHotelCategoryModel->getOne($where, $order);
        if (empty($result)) {
            return [];
        }

        return $result->toArray();
    }

    /**
     *获取多条数据
     * @param $where array
     * @return array
     */
    public function getSome($where, $field = true, $order = true, $page = 0, $limit = 0)
    {
        $start = ($page-1)*$limit;
        $result = $this->tradeHotelCategoryModel->getSome($where, $field, $order, $start, $limit);
        if(empty($result)){
            return [];
        }

        return $result->toArray();
    }

    /**
     * 根据条件返回
     * @param $where array 条件
     * @return array
     */
    public function getCount($where){
        $count = $this->tradeHotelCategoryModel->getCount($where);
        if(!$count) {
            return 0;
        }
        return $count;
    }
}