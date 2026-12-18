<?php
/**
 * 店员app扫一扫
 * author by hengtingmei
 * Date Time: 2020/12/09 18:14
 */
namespace app\storestaff\controller\storestaff;

use app\merchant\model\service\print_order\OrderprintListService;
use app\merchant\model\service\print_order\OrderprintService;
use app\storestaff\model\service\ScanService;

class ScanController extends AuthBaseController {
    /**
     * desc: 店员app首页扫一扫
     * return :array
     */
    public function index(){
        $param = $this->request->param();
        $returnArr = (new ScanService())->indexScan($param, $this->staffUser);
        return api_output(0, $returnArr);
    }

}