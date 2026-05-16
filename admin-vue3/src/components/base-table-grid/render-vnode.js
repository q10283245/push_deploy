import { defineComponent } from "vue";

export default defineComponent({
  name: "BaseTableGridRenderVNode",
  props: {
    renderer: {
      type: Function,
      required: true,
    },
    scope: {
      type: Object,
      required: true,
    },
  },
  setup(props) {
    return () => props.renderer(props.scope);
  },
});
