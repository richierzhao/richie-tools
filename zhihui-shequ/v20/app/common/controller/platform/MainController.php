<?php
/**
 * 后台首页
 * author by hengtingmei
 */
namespace app\common\controller\platform;

use app\common\controller\CommonBaseController;
use app\common\model\service\IndexService;

class MainController extends AuthBaseController {
    public function initialize()
    {
        parent::initialize();
    }

    /**
	 * author by xiaohei
     * desc: 系统后台 配置信息、常用功能 两块不会轮询的功能。
     * return :object
     */
	public function getMainBasicData(){
		$returnArr = [];
        $returnArr = (new IndexService())->getConfigSetSpeedProgress($this->systemUser);
        $returnArr['statistics_data'] = (new IndexService())->getSmallStatisticsData($this->systemUser);
		return api_output(0, $returnArr);
	}

    /**
	 * author by 衡婷妹
     * 获得中部部小块统计数据显示
     * return :object
     */
	public function getMiddleStatisticsData(){
		$param = $this->request->param();
        $returnArr = (new IndexService())->getMiddleStatisticsData($param);
		return api_output(0, $returnArr);
	}

    /**
     * author by 衡婷妹
     * 待办事项
     * return :object
     */
    public function getBacklog(){
        $param = $this->request->param();
        $returnArr = (new IndexService())->getBacklog($param);
        return api_output(0, $returnArr);
    }
}