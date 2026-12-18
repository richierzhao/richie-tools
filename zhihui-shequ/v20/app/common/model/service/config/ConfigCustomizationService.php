<?php
/**
 * 客户定制开关配置
 * Author: hengtingmei
 * Date Time: 2021/11/04 09:01
 */

namespace app\common\model\service\config;

use app\common\model\db\ConfigCustomization;
use think\facade\Cache;

class ConfigCustomizationService {
    public $configObj = null;
    public function __construct()
    {
        $this->configObj = new ConfigCustomization();
    }

    /**
     * 返回正常显示的菜单
     * @return array
     */
    public function getConfigData() {
        // 获得所有菜单
        $returnArr = Cache::get('o2ocustomization');//这里改名的原因是因为系统其他地方用到了这个config名字，所以跟这里冲突了，但又没查出哪里用到
        if(empty($returnArr)){
            $field = 'name,value';
            $configList = $this->getSome([],$field);
            if(!$configList) {
                return [];
            }

            foreach($configList as $key=>$value){
                $returnArr[$value['name']] = $value['value'];
            }
			
            Cache::set('o2ocustomization', $returnArr);
        }
        return $returnArr;
    }

    /**
     * 返回正常显示的菜单
     * @param $id
     * @return array
     */
    public function getSome($where = [],$field=true) {
        $list = $this->configObj->getSome($where,$field);
        if(!$list) {
            return [];
        }
        return $list->toArray();
    }

    /**
     * 查询一条数据
     * @param array $where
     * @return mixed
     */
    public function getOne($where = []) {
        $data = $this->configObj->getOne($where);
        return $data ? $data->toArray() : [];
    }

    /**
     * 查询一条数据 并返回值
     * @param string $field 获得配置项名称
     * @return mixed
     */
    public function getOneField($field) {
        $return = '';
        $where = [
            'name' => $field
        ];
        $data = $this->getOne($where);
        if($data){
            $return = $data['value'];
        }
        return $return;
    }
}
