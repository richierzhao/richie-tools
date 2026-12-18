<?php
	/**
	 * +----------------------------------------------------------------------
	 * 版权所有 2018~2022 合肥快鲸科技有限公司 [ https://www.kuaijing.com.cn ]
	 * +----------------------------------------------------------------------
	 * @author    合肥快鲸科技有限公司
	 * @copyright 合肥快鲸科技有限公司
	 * @link      https://www.kuaijing.com.cn
	 * @Desc      社区系统公用的一些方法或者参数，请勿携带具体业务
	 *            注意，为了避免重复名称污染，该文件的方法名统一使用 trait 开头
	 */

	namespace app\traits\house;

	trait HouseTraits
	{

		/**
		 * 自动对 纯数字的 楼栋，附加 “栋”，比如传参数是“48”，然后会返回 “48(栋)”
		 * @param $name
		 * @param false $hastag 是否用标签包裹
		 *
		 * @return mixed|string
		 */
		public function traitAutoFixLouDongTips($name,$hastag = false)
		{
			if ($hastag){
				return	preg_match('/[\x7f-\xff]/', $name) ? $name : $name . '(栋)';
			}
			return	preg_match('/[\x7f-\xff]/', $name) ? $name : $name . '栋';
		}

		/**
		 * 自动对 纯数字的 单元，附加 “单元”，比如传参数是“2”，然后会返回 “2(单元)”
		 * @param $name
		 * @param false $hastag 是否用标签包裹
		 *
		 * @return mixed|string
		 */
		public function traitAutoFixDanyuanTips($name,$hastag = false)
		{
			if ($hastag){
				return	preg_match('/[\x7f-\xff]/', $name) ? $name : $name . '(单元)';
			}
			return	preg_match('/[\x7f-\xff]/', $name) ? $name : $name . '单元';
		}

		/**
		 * 自动对 纯数字的 楼层，附加 “层”，比如传参数是“2”，然后会返回 “2(层)”
		 * @param $name
		 * @param false $hastag 是否用标签包裹
		 *
		 * @return mixed|string
		 */
		public function traitAutoFixLoucengTips($name,$hastag = false)
		{
			if ($hastag){
				return	preg_match('/[\x7f-\xff]/', $name) ? $name : $name . '(层)';
			}
			return	preg_match('/[\x7f-\xff]/', $name) ? $name : $name . '层';
		}

	}