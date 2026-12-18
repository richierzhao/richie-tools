<?php


namespace app\community\controller\village_api;

use app\community\controller\CommunityBaseController;
use app\community\model\service\DaHuaService;

class DaHuaController extends CommunityBaseController
{
    public function index()
    {
        $dahua_service = new DaHuaService();
        $authInfo = $dahua_service->getToken();
        $data = $dahua_service->cardInfo($authInfo,'','89898989');
        return api_output(0,$data);
    }

    public function openBatch()
    {
        $dahua_service = new DaHuaService();
        $authInfo = $dahua_service->getToken();
        $data = $dahua_service->openBatch($authInfo,4,12123436,'0','0','ACTIVE','2021-12-8','2022-12-8','1234565','1');
        return api_output(0,$data);
    }

    public function add()
    {
        $dahua_service = new DaHuaService();
        $authInfo = $dahua_service->getToken();
        $data = $dahua_service->addPerson($authInfo,'身份证','341281199004249241',$name='小明','66666666',12,$sex='男',$birthday='2018-11-03',$phone='17755159368',$status='在职',16);
        return api_output(0,$data);
    }

}