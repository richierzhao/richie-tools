<?php
	/**
	 * +----------------------------------------------------------------------
	 * 版权所有 2018~2022 合肥快鲸科技有限公司 [ https://www.kuaijing.com.cn ]
	 * +----------------------------------------------------------------------
	 * @author    合肥快鲸科技有限公司
	 * @copyright 合肥快鲸科技有限公司
	 * @link      https://www.kuaijing.com.cn
	 * @Desc      代码功能描述
	 */

	namespace app\common\model\service;

	use app\common\model\db\CommonSystemLog;
	use app\common\model\db\CommonSystemLogInfo;
	use think\Exception;

	class CommonSystemLogService
	{
		private static $logDb;
		private static $logInfoDb;

		public function __construct ()
		{
			if (self::$logDb == NULL){
				self::$logDb = new CommonSystemLog();
			}
			if (self::$logInfoDb == NULL){
				self::$logInfoDb = new CommonSystemLogInfo();
			}
		}

		/**
		 * @param array $data 原数据
		 * @param array $diff 差集数据
		 */
		public function addComonLlog(array $data = [],array $diff =[])
		{

			$logId = self::$logDb->addNewLog($data['logData']);
			$inserList = [];

			foreach ($diff as $key => $value)
			{
				$temp = [];
				$temp['fid'] = $logId;
				$temp['field'] = $key;
				$temp['new_val'] = $value;
				$temp['old_val'] = $data['oldData'][$key];
				$inserList[] = $temp;
			}

			self::$logInfoDb->saveAll($inserList);

		}
	}