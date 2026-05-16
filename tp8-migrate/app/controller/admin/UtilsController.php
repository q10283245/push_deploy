<?php

namespace app\controller\admin;

use app\common\exception\ApiException;
use app\model\system\AgreementModel;
use app\model\system\FileModel;
use app\Request;
use app\service\system\FileService;
use app\service\utils\ConfigGroupService;
use think\facade\Filesystem;

/**
 * 后端杂项/公共类控制器
 */
class UtilsController extends BaseAdminController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }

    /**
     * 获取系统基础信息
     * @return \think\response\Json
     */
    public function GetBaseConfig()
    {
        return $this->success([
            'title' => ConfigGroupService::GetConfig('basis_config', 'system_name'),
            'logo' => ConfigGroupService::GetConfig('basis_config', 'system_logo'),
            'layout_tabs' => ConfigGroupService::GetConfig('basis_config', 'system_config_menu_tabs'),
            'sub_title' => ConfigGroupService::GetConfig('basis_config', 'system_config_sub_title'),
        ]);
    }

    /**
     * 获取协议列表
     * @return \think\response\Json
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function GetPactList()
    {
        $AgreementModel = app()->make(AgreementModel::class);
        $res = $AgreementModel->getList([]);
        return $this->success($res);
    }

    /**
     * 新增/编辑协议
     * @return \think\response\Json
     */
    public function AddPactList()
    {
        $AgreementModel = app()->make(AgreementModel::class);
        $data = $this->request->postMore([
            'id', ['title', ''], ['content', ''], ['status', 0]
        ]);
        try {
            if ($data['id']) {
                $Info = (clone $AgreementModel)->find($data['id']);
            } else {
                $Info = new AgreementModel();
            }
            $res = $Info->save($data);
            return $this->success($res);
        } catch (\Exception $e) {
            return $this->error($e);
        }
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
//        app()->make(UtlisServices::class)->AuditImg($file);
            $saveName = Filesystem::disk('public')->putFile('uploads', $file);
            if ($saveName) {
                //更新文件记录表记录
                FileModel::SaveFile($file, 'storage/' . $saveName, $this->request->info['id'], 0);
            };
            $url = 'storage/' . $saveName;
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