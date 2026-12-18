<?php
/**
 * 外卖店铺service
 * Created by subline.
 * Author: hengtingmei
 * Date Time: 2020/5/19 20:08
 */

namespace app\shop\model\service\store;
use app\shop\model\db\MerchantStoreShop as MerchantStoreShopModel;
use app\shop\model\service\goods\ShopGoodsSortService as ShopGoodsSortService;
class MerchantStoreShopService{
    public $merchantStoreShopModel = null;
    public $sendTimeType = null;
    public function __construct()
    {
		$this->merchantStoreShopModel = new MerchantStoreShopModel();
		
		$this->sendTimeType = [
			'分钟',
			'小时',
			'天',
			'周',
			'月',
		];
	}
	
    /**
     * 根据店铺id获取店铺列表
     * @param $storeId
     * @return array
     */
	public function getStoreByStoreId($storeId){
		$shopStore = $this->merchantStoreShopModel->getStoreByStoreId($storeId);
		if(!$shopStore) {
            return [];
        }
		return $shopStore->toArray();
	}

    /**
     * 获得店铺列表
     * @return array
     */
    public function getSome($where = [], $field = true,$order=true,$page=0,$limit=0){
        $shopStore = $this->merchantStoreShopModel->getSome($where,$field,$order,$page,$limit);
        if(!$shopStore) {
            return [];
        }
        return $shopStore->toArray();
    }

    /**
     * 获取快店店铺详情
     * @param $storeId
     * @author: 张涛
     * @date: 2020/8/25
     */
    public function getStoreShopDetailByStoreId($storeId, $fields = '*')
    {
        $prefix = config('database.connections.mysql.prefix');
        $store = $this->merchantStoreShopModel
            ->alias('shop')
            ->join([$prefix . 'merchant_store' => 'store'], 'store.store_id = shop.store_id')
            ->where(['store.store_id' => $storeId])
            ->field($fields)
            ->find();
        return $store ? $store->toArray() : [];
    }


}