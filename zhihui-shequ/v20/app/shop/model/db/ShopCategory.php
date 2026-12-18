<?php

namespace app\shop\model\db;

use think\Model;

class ShopCategory extends Model{
    
    // 获取分类列表
    public function getLableList($fields='*'){
        
        $result = $this->field($fields)->select()->toArray();

        return $result;
    }
    
    // 获取指定分类
    public function getOneLable($cat_id, $fields='*'){
        
        $result = $this->where(array('cat_id'=>$cat_id))->field($fields)->find()->toArray();

        return $result;
    }

}