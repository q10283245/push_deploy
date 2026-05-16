<?php

namespace app\model\system;

use app\model\BaseModel;
use think\file\UploadedFile;

/**
 * 系统文件Model
 */
class FileModel extends BaseModel
{
    protected $name = 'file';

    /**
     * 新增上传记录
     * @param $name //文件名
     * @param $ext //扩展名
     * @param $src //链接 半链
     * @param $size //大小
     * @param $md5 //md5
     * @param $user_id //上传人
     * @param $type //文件类型 0文件 1音频  2视频
     * @return FileModel|array|mixed|\think\Model
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function SaveFile(UploadedFile $file, $url, $user_id, $type = 0)
    {
        $Info = self::where('md5', $file->md5())->find();
        if (!$Info) {
            return self::create([
                'name' => $file->getOriginalName(),
                'ext' => $file->getExtension(),
                'src' => $url,
                'size' => $file->getSize(),
                'md5' => $file->md5(),
                'user_id' => $user_id,
                'type' => $type,
            ]);
        } else {
            return $Info;
        }

    }
}