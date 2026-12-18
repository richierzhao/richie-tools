<?php

namespace app\merchant\controller\api;

use app\common\model\service\AreaService;
use app\common\model\service\ResourceService;
use app\merchant\model\service\MerchantService;
use app\merchant\model\service\MerchantStoreService;

class MerchantController extends ApiBaseController
{
    public function store()
    {
        $merId = $this->request->param('mer_id', 0, 'intval');
        $store_id = $this->request->param('store_id', 0, 'intval');
        $lng = $this->request->param('lng');
        $lat = $this->request->param('lat');
        if ($merId < 1) {
            return api_output(1001, [], L_('参数错误'));
        }

        $stores = (new MerchantStoreService())->getStoreListByMerId($merId, 'store_id,province_id,city_id,area_id,adress,phone,name,score,long,lat',[['status','=',1],['store_id','<>',$store_id]]);
        $return = ResourceService::storeListsModel($stores,$lat,$lng);
        return api_output(0, ['lists' => $return]);
    }
}