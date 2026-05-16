import request from "@/api/request";

export function getDeployReleaseLogList(params) {
  return request({
    url: "/DeployReleaseLog",
    method: "get",
    params,
  });
}

export function getDeployReleaseLogInfo(id) {
  return request({
    url: `/DeployReleaseLog/read/${id}`,
    method: "get",
  });
}

export function saveDeployReleaseLog(data) {
  return request({
    url: "/DeployReleaseLog/save",
    method: "post",
    data,
  });
}

export function deleteDeployReleaseLog(id) {
  return request({
    url: `/DeployReleaseLog/del/${id}`,
    method: "get",
  });
}

export function deployReleaseLog(id) {
  return request({
    url: `/DeployReleaseLog/deploy/${id}`,
    method: "post",
  });
}
