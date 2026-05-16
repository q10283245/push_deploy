import request from "@/api/request";

export function login(data) {
  return request({
    url: "/login",
    method: "post",
    data,
  });
}

export function logout() {
  return request({
    url: "/system/logout",
    method: "get",
  });
}

export function getInfo() {
  return request({
    url: "/system/user/info",
    method: "get",
  });
}

export function getSystemInfo() {
  return request({
    url: "/getSiteConfig",
    method: "get",
  });
}
