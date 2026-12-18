<?php


class House_village_pile_equipmentModel extends Model
{
    public function getList($where=[], $pageSize = 15, $field=true,$order='id DESC')
    {
        $return = array();
        $count = $this->where($where)->count();
        import('@.ORG.merchant_page');
        $p = new Page($count, $pageSize, 'page');
        $list = $this->field($field)->where($where)->order($order)->limit($p->firstRow . ',' . $p->listRows)->select();
        if ($list) {
            $return['count'] = count($list);
            $return['pagebar'] = $p->show();
            $return['list'] = $list;
        }

        return $return;
    }
}