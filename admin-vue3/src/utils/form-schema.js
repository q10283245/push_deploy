function cloneValue(value) {
  if (Array.isArray(value)) {
    return value.map((item) => cloneValue(item));
  }

  if (value && typeof value === "object") {
    const cloned = {};
    Object.keys(value).forEach((key) => {
      cloned[key] = cloneValue(value[key]);
    });
    return cloned;
  }
  return value;
}

function normalizeSideContent(side) {
  if (!side || typeof side !== "object" || Array.isArray(side)) {
    return side;
  }

  const html = side.domProps?.innerHTML;
  const style = {
    width: "100%",
    display: "block",
    marginTop: "6px",
    lineHeight: 1.6,
    ...(side.style || {}),
  };

  const normalized = {
    ...side,
    style,
  };

  if (html) {
    normalized.children = side.children?.length ? side.children : [html];
    normalized.props = {
      ...(side.props || {}),
      innerHTML: html,
    };
  }

  delete normalized.domProps;
  return normalized;
}

function normalizeRule(rule) {
  if (!rule || typeof rule !== "object") {
    return rule;
  }

  if (rule.title && !/[:：]$/.test(rule.title)) {
    rule.title += "：";
  }

  if (Array.isArray(rule.control) && rule.control.length > 0) {
    rule.control = rule.control.map((control) => ({
      ...control,
      rule: normalizeRules(control.rule || []),
    }));
  }

  if (rule.suffix) {
    rule.suffix = normalizeSideContent(rule.suffix);
  }

  if (rule.prefix) {
    rule.prefix = normalizeSideContent(rule.prefix);
  }

  if (rule.type === "switch" && rule.props) {
    const activeText = rule.props.activeText ?? rule.props[1] ?? rule.props["1"];
    const inactiveText = rule.props.inactiveText ?? rule.props[0] ?? rule.props["0"];
    if (activeText !== undefined) {
      rule.props.activeText = activeText;
    }
    if (inactiveText !== undefined) {
      rule.props.inactiveText = inactiveText;
    }
    delete rule.props[0];
    delete rule.props[1];
    delete rule.props["0"];
    delete rule.props["1"];
  }

  if (["select", "cascader", "datePicker", "timePicker"].includes(rule.type || "")) {
    rule.props = {
      ...(rule.props || {}),
      teleported: true,
    };
  }

  if (rule.props?.visible_on && typeof rule.props.visible_on === "object") {
    rule.__visibleOn = { ...rule.props.visible_on };
    delete rule.props.visible_on;
  }

  return rule;
}

function normalizeRules(rules = []) {
  if (!Array.isArray(rules)) {
    return [];
  }

  return rules.map((item) => normalizeRule(item));
}

export function normalizeFormSchema(source, runtimeConfig = {}) {
  const payload = source?.data ? source.data : source;
  const schema = cloneValue(payload || {});

  schema.config = schema.config || {};
  schema.config.form = schema.config.form || {};
  schema.config.formData = schema.config.formData || {};
  schema.config.row = {
    gutter: 16,
    ...(schema.config.row || {}),
  };
  schema.config.form = {
    labelWidth: "105px",
    labelPosition: "right",
    ...(schema.config.form || {}),
  };
  delete schema.config.form.size;

  if (runtimeConfig.formData && typeof runtimeConfig.formData === "object") {
    schema.config.formData = {
      ...schema.config.formData,
      ...runtimeConfig.formData,
    };
  }

  if (runtimeConfig.hideDefaultButtons) {
    schema.config.submitBtn = false;
    schema.config.resetBtn = false;
  }

  schema.config.global = schema.config.global || {};
  const uploadProps = schema.config.global.upload?.props || {};
  schema.config.global.upload = {
    ...(schema.config.global.upload || {}),
    props: {
      ...uploadProps,
      onSuccess(rep, file) {
        if (rep && (rep.code === 200 || rep.status === 200)) {
          file.url = rep.data?.src || rep.data?.url || rep.data || file.url;
        }
        if (typeof uploadProps.onSuccess === "function") {
          uploadProps.onSuccess(rep, file);
        }
      },
    },
  };

  schema.rules = normalizeRules(schema.rules);
  if (Array.isArray(schema.tabs)) {
    schema.tabs = schema.tabs.map((tab) => ({
      ...tab,
      rules: normalizeRules(tab.rules),
    }));
  }

  return schema;
}
