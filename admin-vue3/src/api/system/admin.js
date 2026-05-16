import request from "@/api/request";

export function getAdminList(data) {
  return request({
    url: "/system/user/list",
    method: "post",
    data,
  });
}

export function saveAdminUser(data) {
  return request({
    url: data.id ? `/system/user/edit/${data.id}` : "/system/user/add",
    method: "post",
    data,
  });
}

export function getBaseConfig() {
  return request({
    url: "/system/config/base",
    method: "get",
  });
}

export function saveBaseConfig(data) {
  return request({
    url: "/system/config/base",
    method: "post",
    data,
  });
}

export function getPactList(params) {
  return request({
    url: "/system/pact/list",
    method: "get",
    params,
  });
}

export function savePact(data) {
  return request({
    url: "/system/pact/add",
    method: "post",
    data,
  });
}

export function getSystemLogs(data) {
  return request({
    url: "/system/log",
    method: "post",
    data,
  });
}

export function getProfile() {
  return request({
    url: "/system/admin/info",
    method: "get",
  });
}
