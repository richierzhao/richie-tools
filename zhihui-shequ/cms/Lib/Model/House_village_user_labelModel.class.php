<?php
class House_village_user_labelModel extends Model
{
	// 政治面貌
	public $user_political_affiliation_title = '政治面貌';
	public $user_political_affiliation_arr = array(
		1 => '党员',
		2 => '共青团员',
		3 => '群众',
	);
	// 特殊人群
	public $user_special_groups_title = '特殊人群';
	public $user_special_groups_arr = array(
		1 => '刑满释放',
		2 => '社区矫正',
		3 => '重点青少年',
		4 => '吸毒',
		5 => '艾滋病',
		6 => '精神病',
	);
	// 重点人群
	public $user_focus_groups_title = '重点人群';
	public $user_focus_groups_arr = array(
		1 => '服刑人员',
		2 => '非法组织',
		3 => '上访人员'
	);
	// 弱势困难群体
	public $user_vulnerable_groups_title = '关怀群体';
	public $user_vulnerable_groups_arr = array(
		1 => '低保',
		2 => '残疾人',
		3 => '空巢',
		4 => '失独老人',
		5 => '孤寡老人',
        6 => '退役军人',
        7 => '留守儿童',
	);

	/**
	 * @param $value
	 * @param string $field
	 * @return mixed
	 */
	public function getInfo($value, $field='bind_id') {
		$where = array();
		$where[$field] = $value;
		$info = $this->where($where)->find();
		if ($info && $info['user_special_groups']) {
			$info['user_special_groups'] = explode(',',$info['user_special_groups']);
		}
		if ($info && $info['user_focus_groups']) {
			$info['user_focus_groups'] = explode(',',$info['user_focus_groups']);
		}
		if ($info && $info['user_vulnerable_groups']) {
			$info['user_vulnerable_groups'] = explode(',',$info['user_vulnerable_groups']);
		}
		return $info;
	}
}
?>