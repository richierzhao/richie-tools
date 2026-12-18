<?php
declare (strict_types = 1);

namespace app\middleware;
use app\common\model\service\AdminLogService;
use app\common\model\service\MerchantLogService;
use token\Token;
class Logger
{
	// 此日志会较user中间件先触发，先获得用户信息。
	private $log_uid;
    /**
     * 日志中间件
     *
     * @param \think\Request $request
     * @param \Closure       $next
     * @return Response
     */
    public function handle($request, \Closure $next)
    {
		//校验token
        $token = Token::checkToken(Token::getToken());
		$this->log_uid = $token['memberId'];
		
		$params = $request->param();
		// 前端会传 system_type，分别代表各个后台
		if($params && isset($params['system_type']) && count($params) > 1 && $this->log_uid){
			switch($params['system_type']){
				case 'platform':	//系统后台
					$this->logger_admin($request);
					break;
				case 'merchant':	//商家后台
					$this->logger_merchant($request, 'merchant');
					break;
				case 'storestaff':	//店员后台
					$this->logger_merchant($request, 'storestaff');
					break;
			}
		}
		
        return $next($request);
    }
	
	/**
	 * 系统后台日志记录
	 *
	 * @Description
	 * @Author Jaty
	 * @DateTime 2021-06-03
	 *
	 * @param [type] $request
	 * @return void
	 */
	private function logger_admin($request){
		$serverParams = $request->server();
		$dataLog = [
			'admin_id' => $this->log_uid,
			'action' => str_replace($serverParams['SCRIPT_NAME'], '', $serverParams['REQUEST_URI']),
			'content' => serialize($request->post()),
			'add_time' => time(),
			'add_ip' => get_client_ip(),
		];
		$adminLogService = new AdminLogService();
		$adminLogService->addLog($dataLog);
	}

	/**
	 * 系统商家日志记录
	 *
	 * @Description
	 * @Author Jaty
	 * @DateTime 2021-06-03
	 *
	 * @param [type] $request
	 * @return void
	 */
	private function logger_merchant($request, $loginType){

		$serverParams = $request->server();
		$cookies = $request->cookie();
		$dataLog = [
			'action' => str_replace($serverParams['SCRIPT_NAME'], '', $serverParams['REQUEST_URI']),
			'content' => serialize($request->post()),
			'add_time' => time(),
			'add_ip' => get_client_ip(),
		];

		//判断身份
		if($loginType == 'merchant'){
			$dataLog['mer_id'] = $this->log_uid;
		}else{
			$dataLog['staff_id'] = $this->log_uid;

			//判断是不是商家在登录店员
			if(isset($cookies['merchant_access_token'])){
				$adminToken = Token::checkToken($cookies['merchant_access_token']);
				$dataLog['mer_id'] = $adminToken['memberId'];
			}
		}

		//判断是不是平台在登录
		if(isset($cookies['platform_access_token'])){
			$adminToken = Token::checkToken($cookies['platform_access_token']);
			$dataLog['admin_id'] = $adminToken['memberId'];
		}

		
		$merchantLogService = new MerchantLogService();
		$merchantLogService->addLog($dataLog);
	}
}
