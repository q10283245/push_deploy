import { createApp, h } from "vue";
import { ElLoading } from "element-plus";
import { ElConfigProvider } from "element-plus";
import formCreate from "@form-create/element-ui";
import formCreateAutoImport from "@form-create/element-ui/auto-import";
import request from "@/api/request";
import MediaUpload from "@/components/media-upload.vue";
import WangEditor from "@/components/wang-editor.vue";
import ModalFormDialog from "@/components/modal-form-dialog.vue";
import { normalizeFormSchema } from "@/utils/form-schema";

formCreate.use(formCreateAutoImport);
formCreate.component("MediaUpload", MediaUpload);
formCreate.component("WangEditor", WangEditor);

let uniqueId = 1;

function nextId() {
  uniqueId += 1;
  return uniqueId;
}

function getConfigSize() {
  const size = localStorage.getItem("ui-size") || "default";
  return size === "default" ? undefined : size;
}

function normalizeFormRequest(source) {
  if (source && typeof source.then === "function") {
    return source;
  }

  if (typeof source === "string") {
    return request.get(source);
  }

  if (source && typeof source === "object" && source.url) {
    const method = String(source.method || "get").toLowerCase();
    if (["get", "delete"].includes(method)) {
      return request({
        url: source.url,
        method,
        params: source.params,
      });
    }

    return request({
      url: source.url,
      method,
      data: source.data,
    });
  }

  return Promise.reject(new Error("modalForm 第一个参数格式不正确"));
}

export default function modalForm(formSource, config = {}) {
  const formRequestPromise = normalizeFormRequest(formSource);

  return new Promise((resolve, reject) => {
    const loading = ElLoading.service({
      fullscreen: true,
      text: "加载中...",
    });

    formRequestPromise
      .then((res) => {
        loading.close();
        const schema = normalizeFormSchema(res, {
          formData: config.formData,
          hideDefaultButtons: true,
        });
        const modalCfg = schema.config?.modal || {};
        const container = document.createElement("div");
        document.body.appendChild(container);

        let app;

        const cleanup = () => {
          if (app) {
            app.unmount();
          }
          if (container.parentNode) {
            container.parentNode.removeChild(container);
          }
        };

        const handleClose = () => {
          cleanup();
          reject(new Error("用户取消操作"));
        };

        const handleSubmitted = (payload, response) => {
          cleanup();
          resolve(response || payload);
        };

        app = createApp({
          render() {
            return h(
              ElConfigProvider,
              {
                size: getConfigSize(),
              },
              {
                default: () =>
                  h(ModalFormDialog, {
                    key: nextId(),
                    schema,
                    title: schema.title || "表单",
                    width: modalCfg.fullscreen ? "100vw" : modalCfg.width || config.width || "660px",
                    top: modalCfg.top || "10vh",
                    fullscreen: Boolean(modalCfg.fullscreen),
                    customClass: modalCfg.customClass || config.class || "fc-modal-form",
                    confirmText: config.confirmText || "确定",
                    cancelText: config.cancelText || "取消",
                    onClose: handleClose,
                    onSubmitted: handleSubmitted,
                  }),
              }
            );
          },
        });

        app.use(formCreate);
        app.mount(container);
      })
      .catch((error) => {
        loading.close();
        reject(error);
      });
  });
}
