import { createApp } from "vue";
import { createPinia } from "pinia";
import formCreate from "@form-create/element-ui";
import formCreateAutoImport from "@form-create/element-ui/auto-import";
import "element-plus/theme-chalk/dark/css-vars.css";
import "element-plus/theme-chalk/el-overlay.css";
import "element-plus/theme-chalk/el-message-box.css";
import "element-plus/theme-chalk/el-message.css";
import App from "./App.vue";
import router from "./router";
import { registerAuthDirective } from "./directives/auth";
import MediaUpload from "@/components/media-upload.vue";
import WangEditor from "@/components/wang-editor.vue";
import request from "@/api/request";
import modalForm from "@/utils/modal-form";
import "./styles.css";

const app = createApp(App);
const pinia = createPinia();

formCreate.use(formCreateAutoImport);
formCreate.component("MediaUpload", MediaUpload);
formCreate.component("WangEditor", WangEditor);

app.use(pinia);
app.use(formCreate);
app.use(router);
registerAuthDirective(app);

app.config.globalProperties.$request = request;
app.config.globalProperties.$modalForm = modalForm;
app.provide("baseTableGridOptions", {
  pagination: {
    enabled: true,
    page: 1,
    pageSize: 20,
    pageField: "page",
    pageSizeField: "limit",
    total: 0,
    pageSizes: [10, 20, 50, 100],
  },
});

app.mount("#app");
