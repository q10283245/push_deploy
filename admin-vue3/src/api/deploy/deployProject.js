import request from "@/api/request";

export function getDeployProjectList(params) {
  return request({
    url: "/DeployProject",
    method: "get",
    params,
  });
}

export function getDeployProjectInfo(id) {
  return request({
    url: `/DeployProject/read/${id}`,
    method: "get",
  });
}

export function saveDeployProject(data) {
  return request({
    url: "/DeployProject/save",
    method: "post",
    data,
  });
}

export function deleteDeployProject(id) {
  return request({
    url: `/DeployProject/del/${id}`,
    method: "get",
  });
}

export function getDeployProjectOptions() {
  return request({
    url: "/DeployProject/option",
    method: "get",
  });
}

export function getDeployProjectInitInfo(id) {
  return request({
    url: `/DeployProject/init_info/${id}`,
    method: "get",
  });
}
