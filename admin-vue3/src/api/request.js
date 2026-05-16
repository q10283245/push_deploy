import axios from "axios";
import { ElMessage, ElMessageBox } from "element-plus";
import { getToken, removeToken } from "@/utils/auth";

const request = axios.create({
  baseURL: import.meta.env.VITE_BASE_API || "/dev_api",
  timeout: 50000,
});

request.interceptors.request.use(
  (config) => {
    const token = getToken();

    if (token) {
      config.headers.Authorization = `bearer ${token}`;
    }

    return config;
  },
  (error) => Promise.reject(error)
);

let reloginPending = false;

request.interceptors.response.use(
  (response) => {
    const payload = response.data;

    if (payload.code !== 200) {
      ElMessage.error(payload.msg || "请求失败");

      if ([50008, 50012, 50014].includes(payload.code) && !reloginPending) {
        reloginPending = true;
        ElMessageBox.confirm("登录状态已失效，请重新登录。", "提示", {
          type: "warning",
          confirmButtonText: "重新登录",
          cancelButtonText: "取消",
        })
          .then(() => {
            removeToken();
            window.location.href = "/login";
          })
          .finally(() => {
            reloginPending = false;
          });
      }

      return Promise.reject(new Error(payload.msg || "请求失败"));
    }

    return payload;
  },
  (error) => {
    ElMessage.error(error.message || "网络异常");
    return Promise.reject(error);
  }
);

export default request;
