<?php

namespace app\controller\api;

use app\common\exception\ApiException;
use app\model\system\FileModel;
use app\model\system\SystemCityModel;
use app\Request;
use app\service\system\FileService;
use think\facade\Filesystem;

/**
 * 后端杂项/公共类控制器
 */
class ToolsController extends ApiController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }

    /**
     * 获取城市列表
     * @param $pid
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetCityList($pid = 0)
    {
        if ($pid == 0) {
            $list = SystemCityModel::where('level', '<=', 3)->select()->toArray();
        } else {
//            $Ids = SystemCityModel::RecursionList([$pid]);
            $Ids = SystemCityModel::RecursionList($pid);
            $list = SystemCityModel::whereIn('id', $Ids)->select()->toArray();
        }
        $list = list_to_tree($list, 'id', 'pid', 'children');
        return $this->success($list);
    }


    /**
     * 上传图片
     * @return \think\response\Json
     */
    public function UploadImg()
    {
        $file = $this->request->file('file');
        try {
            if (!$file) throw new ApiException('不存在的文件');
            $FileServices = app()->make(FileService::class);
            $md5 = $file->md5();
            $url = $FileServices->Get(['md5' => $md5], 'src');
            if ($url) return $this->success($url);
            //图片审查
            //app()->make(UtlisServices::class)->AuditImg($file);
            $saveName = Filesystem::disk('public')->putFile('uploads', $file);
            if ($saveName) {
                //更新文件记录表记录
                FileModel::SaveFile($file, '/storage/' . $saveName, $this->request->uid, 0);
            };
            $url = '/storage/' . $saveName;
            return $this->success($url);
            //如果需要上传阿里云oss再启用下面的代码片段
//        $filePath = public_path() . 'storage/' . $saveName;
//        $res = app()->make(OssServices::class)->uploadFile($saveName, $filePath);
//            if ($res['oss-request-url']) {
            //上传成功
//                app()->make(FileServices::class)->AddFileLog($file->getOriginalName(), $file->md5(), $file->getSize(), $file->extension(), $res['oss-request-url'], $this->request->uid, 1);
//            }
//            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
    }
}