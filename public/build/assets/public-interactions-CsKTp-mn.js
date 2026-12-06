import{n as e,r as t,t as n}from"./jsx-runtime-Bh0a6Smw.js";var r=e(),i=n(),a=t();function o(e){let t=e.replace(`#`,``);(t.length===3||t.length===4)&&(t=t.split(``).map(e=>e+e).join(``));let n=t.length>=8?parseInt(t.slice(6,8),16)/255:1;return[parseInt(t.slice(0,2),16)/255,parseInt(t.slice(2,4),16)/255,parseInt(t.slice(4,6),16)/255,n]}function s(e,t,n){e/=255,t/=255,n/=255;let r=Math.max(e,t,n),i=r-Math.min(e,t,n),a=0,o=r===0?0:i/r;return i!==0&&(a=r===e?((t-n)/i+6)%6:r===t?(n-e)/i+2:(e-t)/i+4,a/=6),[a,o,r]}function c(e,t,n){let r=Math.floor(e*6),i=e*6-r,a=n*(1-t),o=n*(1-i*t),s=n*(1-(1-i)*t),c=0,l=0,u=0;switch(r%6){case 0:c=n,l=s,u=a;break;case 1:c=o,l=n,u=a;break;case 2:c=a,l=n,u=s;break;case 3:c=a,l=o,u=n;break;case 4:c=s,l=a,u=n;break;case 5:c=n,l=a,u=o}return[Math.round(c*255),Math.round(l*255),Math.round(u*255)]}var l=66,u=66,d=1500,f=1,p=16,m=96,h=2,g={colorBack:`#00000000`,speed:1,repetition:1.5,softness:.05,shiftRed:.3,shiftBlue:.3,distortion:.1,contour:.4,angle:90,shape:0,scale:1,rotation:0,offsetX:0,offsetY:0,originX:.5,originY:.5,worldWidth:0,worldHeight:0,fit:1},_={chromatic:{name:`chromatic`,modes:{dark:{...g,colorTint:`#88ccff2e`,shiftRed:.75,shiftBlue:.75,repetition:2,softness:.09,shaderOpacity:1},light:{...g,colorTint:`#66b0ff99`,shiftRed:.6,shiftBlue:.6,shaderOpacity:1}}},silver:{name:`silver`,modes:{dark:{...g,colorTint:`#ffffff66`,shaderOpacity:.88},light:{...g,colorTint:`#ffffff40`,shaderOpacity:1}}},gold:{name:`gold`,modes:{dark:{...g,colorTint:`#ffcc55cc`,speed:.85,shaderOpacity:.92},light:{...g,colorTint:`#f7d488aa`,shaderOpacity:1}}}},v=`#version 300 es
precision mediump float;

uniform sampler2D u_image;
uniform float u_imageAspectRatio;

uniform vec2 u_resolution;
uniform float u_time;

uniform vec4 u_colorBack;
uniform vec4 u_colorTint;

uniform float u_softness;
uniform float u_repetition;
uniform float u_shiftRed;
uniform float u_shiftBlue;
uniform float u_distortion;
uniform float u_contour;
uniform float u_angle;

uniform float u_shape;
uniform bool u_isImage;

in vec2 v_objectUV;
in vec2 v_responsiveUV;
in vec2 v_responsiveBoxGivenSize;
in vec2 v_imageUV;

out vec4 fragColor;


#define TWO_PI 6.28318530718
#define PI 3.14159265358979323846


vec2 rotate(vec2 uv, float th) {
  return mat2(cos(th), sin(th), -sin(th), cos(th)) * uv;
}


vec3 permute(vec3 x) { return mod(((x * 34.0) + 1.0) * x, 289.0); }
float snoise(vec2 v) {
  const vec4 C = vec4(0.211324865405187, 0.366025403784439,
    -0.577350269189626, 0.024390243902439);
  vec2 i = floor(v + dot(v, C.yy));
  vec2 x0 = v - i + dot(i, C.xx);
  vec2 i1;
  i1 = (x0.x > x0.y) ? vec2(1.0, 0.0) : vec2(0.0, 1.0);
  vec4 x12 = x0.xyxy + C.xxzz;
  x12.xy -= i1;
  i = mod(i, 289.0);
  vec3 p = permute(permute(i.y + vec3(0.0, i1.y, 1.0))
    + i.x + vec3(0.0, i1.x, 1.0));
  vec3 m = max(0.5 - vec3(dot(x0, x0), dot(x12.xy, x12.xy),
      dot(x12.zw, x12.zw)), 0.0);
  m = m * m;
  m = m * m;
  vec3 x = 2.0 * fract(p * C.www) - 1.0;
  vec3 h = abs(x) - 0.5;
  vec3 ox = floor(x + 0.5);
  vec3 a0 = x - ox;
  m *= 1.79284291400159 - 0.85373472095314 * (a0 * a0 + h * h);
  vec3 g;
  g.x = a0.x * x0.x + h.x * x0.y;
  g.yz = a0.yz * x12.xz + h.yz * x12.yw;
  return 130.0 * dot(m, g);
}


float getColorChanges(float c1, float c2, float stripe_p, vec3 w, float blur, float bump, float tint) {

  float ch = mix(c2, c1, smoothstep(.0, 2. * blur, stripe_p));

  float border = w[0];
  ch = mix(ch, c2, smoothstep(border, border + 2. * blur, stripe_p));

  if (u_isImage == true) {
    bump = smoothstep(.2, .8, bump);
  }
  border = w[0] + .4 * (1. - bump) * w[1];
  ch = mix(ch, c1, smoothstep(border, border + 2. * blur, stripe_p));

  border = w[0] + .5 * (1. - bump) * w[1];
  ch = mix(ch, c2, smoothstep(border, border + 2. * blur, stripe_p));

  border = w[0] + w[1];
  ch = mix(ch, c1, smoothstep(border, border + 2. * blur, stripe_p));

  float gradient_t = (stripe_p - w[0] - w[1]) / w[2];
  float gradient = mix(c1, c2, smoothstep(0., 1., gradient_t));
  ch = mix(ch, gradient, smoothstep(border, border + .5 * blur, stripe_p));

  // Tint color is applied with color burn blending
  ch = mix(ch, 1. - min(1., (1. - ch) / max(tint, 0.0001)), u_colorTint.a);
  return ch;
}

float getImgFrame(vec2 uv, float th) {
  float frame = 1.;
  frame *= smoothstep(0., th, uv.y);
  frame *= 1.0 - smoothstep(1. - th, 1., uv.y);
  frame *= smoothstep(0., th, uv.x);
  frame *= 1.0 - smoothstep(1. - th, 1., uv.x);
  return frame;
}

float blurEdge3x3(sampler2D tex, vec2 uv, vec2 dudx, vec2 dudy, float radius, float centerSample) {
  vec2 texel = 1.0 / vec2(textureSize(tex, 0));
  vec2 r = radius * texel;

  float w1 = 1.0, w2 = 2.0, w4 = 4.0;
  float norm = 16.0;
  float sum = w4 * centerSample;

  sum += w2 * textureGrad(tex, uv + vec2(0.0, -r.y), dudx, dudy).r;
  sum += w2 * textureGrad(tex, uv + vec2(0.0, r.y), dudx, dudy).r;
  sum += w2 * textureGrad(tex, uv + vec2(-r.x, 0.0), dudx, dudy).r;
  sum += w2 * textureGrad(tex, uv + vec2(r.x, 0.0), dudx, dudy).r;

  sum += w1 * textureGrad(tex, uv + vec2(-r.x, -r.y), dudx, dudy).r;
  sum += w1 * textureGrad(tex, uv + vec2(r.x, -r.y), dudx, dudy).r;
  sum += w1 * textureGrad(tex, uv + vec2(-r.x, r.y), dudx, dudy).r;
  sum += w1 * textureGrad(tex, uv + vec2(r.x, r.y), dudx, dudy).r;

  return sum / norm;
}

float lst(float edge0, float edge1, float x) {
  return clamp((x - edge0) / (edge1 - edge0), 0.0, 1.0);
}

void main() {

  const float firstFrameOffset = 2.8;
  float t = .3 * (u_time + firstFrameOffset);

  vec2 uv = v_imageUV;
  vec2 dudx = dFdx(v_imageUV);
  vec2 dudy = dFdy(v_imageUV);
  vec4 img = textureGrad(u_image, uv, dudx, dudy);

  if (u_isImage == false) {
    uv = v_objectUV + .5;
    uv.y = 1. - uv.y;
  }

  float cycleWidth = u_repetition;
  float edge = 0.;
  float contOffset = 1.;

  vec2 rotatedUV = uv - vec2(.5);
  float angle = (-u_angle + 70.) * PI / 180.;
  float cosA = cos(angle);
  float sinA = sin(angle);
  rotatedUV = vec2(
  rotatedUV.x * cosA - rotatedUV.y * sinA,
  rotatedUV.x * sinA + rotatedUV.y * cosA
  ) + vec2(.5);

  if (u_isImage == true) {
    float edgeRaw = img.r;
    edge = blurEdge3x3(u_image, uv, dudx, dudy, 6., edgeRaw);
    edge = pow(edge, 1.6);
    edge *= mix(0.0, 1.0, smoothstep(0.0, 0.4, u_contour));
  } else {
    if (u_shape < 1.) {
      // full-fill on canvas
      vec2 borderUV = v_responsiveUV + .5;
      float ratio = v_responsiveBoxGivenSize.x / v_responsiveBoxGivenSize.y;
      vec2 mask = min(borderUV, 1. - borderUV);
      vec2 pixel_thickness = min(250. / v_responsiveBoxGivenSize, vec2(.5));
      float maskX = smoothstep(0.0, pixel_thickness.x, mask.x);
      float maskY = smoothstep(0.0, pixel_thickness.y, mask.y);
      maskX = pow(maskX, .25);
      maskY = pow(maskY, .25);
      edge = clamp(1. - maskX * maskY, 0., 1.);

      uv = v_responsiveUV;
      if (ratio > 1.) {
        uv.y /= ratio;
      } else {
        uv.x *= ratio;
      }
      uv += .5;
      uv.y = 1. - uv.y;

      cycleWidth *= 2.;
      contOffset = 1.5;

    } else if (u_shape < 2.) {
      // circle
      vec2 shapeUV = uv - .5;
      shapeUV *= .67;
      edge = pow(clamp(3. * length(shapeUV), 0., 1.), 18.);
    } else if (u_shape < 3.) {
      // daisy
      vec2 shapeUV = uv - .5;
      shapeUV *= 1.68;

      float r = length(shapeUV) * 2.;
      float a = atan(shapeUV.y, shapeUV.x) + .2;
      r *= (1. + .05 * sin(3. * a + 2. * t));
      float f = abs(cos(a * 3.));
      edge = smoothstep(f, f + .7, r);
      edge *= edge;

      uv *= .8;
      cycleWidth *= 1.6;

    } else if (u_shape < 4.) {
      // diamond
      vec2 shapeUV = uv - .5;
      shapeUV = rotate(shapeUV, .25 * PI);
      shapeUV *= 1.42;
      shapeUV += .5;
      vec2 mask = min(shapeUV, 1. - shapeUV);
      vec2 pixel_thickness = vec2(.15);
      float maskX = smoothstep(0.0, pixel_thickness.x, mask.x);
      float maskY = smoothstep(0.0, pixel_thickness.y, mask.y);
      maskX = pow(maskX, .25);
      maskY = pow(maskY, .25);
      edge = clamp(1. - maskX * maskY, 0., 1.);
    } else if (u_shape < 5.) {
      // metaballs
      vec2 shapeUV = uv - .5;
      shapeUV *= 1.3;
      edge = 0.;
      for (int i = 0; i < 5; i++) {
        float fi = float(i);
        float speed = 1.5 + 2./3. * sin(fi * 12.345);
        float angle = -fi * 1.5;
        vec2 dir1 = vec2(cos(angle), sin(angle));
        vec2 dir2 = vec2(cos(angle + 1.57), sin(angle + 1.));
        vec2 traj = .4 * (dir1 * sin(t * speed + fi * 1.23) + dir2 * cos(t * (speed * 0.7) + fi * 2.17));
        float d = length(shapeUV + traj);
        edge += pow(1.0 - clamp(d, 0.0, 1.0), 4.0);
      }
      edge = 1. - smoothstep(.65, .9, edge);
      edge = pow(edge, 4.);
    }

    edge = mix(smoothstep(.9 - 2. * fwidth(edge), .9, edge), edge, smoothstep(0.0, 0.4, u_contour));

  }

  float opacity = 0.;
  if (u_isImage == true) {
    opacity = img.g;
    float frame = getImgFrame(v_imageUV, 0.);
    opacity *= frame;
  } else {
    opacity = 1. - smoothstep(.9 - 2. * fwidth(edge), .9, edge);
    if (u_shape < 2.) {
      edge = 1.2 * edge;
    } else if (u_shape < 5.) {
      edge = 1.8 * pow(edge, 1.5);
    }
  }

  float diagBLtoTR = rotatedUV.x - rotatedUV.y;
  float diagTLtoBR = rotatedUV.x + rotatedUV.y;

  vec3 color = vec3(0.);
  vec3 color1 = vec3(.98, 0.98, 1.);
  vec3 color2 = vec3(.1, .1, .1 + .1 * smoothstep(.7, 1.3, diagTLtoBR));

  vec2 grad_uv = uv - .5;

  float dist = length(grad_uv + vec2(0., .2 * diagBLtoTR));
  grad_uv = rotate(grad_uv, (.25 - .2 * diagBLtoTR) * PI);
  float direction = grad_uv.x;

  float bump = pow(1.8 * dist, 1.2);
  bump = 1. - bump;
  bump *= pow(uv.y, .3);


  float thin_strip_1_ratio = .12 / cycleWidth * (1. - .4 * bump);
  float thin_strip_2_ratio = .07 / cycleWidth * (1. + .4 * bump);
  float wide_strip_ratio = (1. - thin_strip_1_ratio - thin_strip_2_ratio);

  float thin_strip_1_width = cycleWidth * thin_strip_1_ratio;
  float thin_strip_2_width = cycleWidth * thin_strip_2_ratio;

  float noise = snoise(uv - t);

  edge += (1. - edge) * u_distortion * noise;

  direction += diagBLtoTR;
  float contour = 0.;
  direction -= 2. * noise * diagBLtoTR * (smoothstep(0., 1., edge) * (1.0 - smoothstep(0., 1., edge)));
  direction *= mix(1., 1. - edge, smoothstep(.5, 1., u_contour));
  direction -= 1.7 * edge * smoothstep(.5, 1., u_contour);
  direction += .2 * pow(u_contour, 4.) * (1.0 - smoothstep(0., 1., edge));

  bump *= clamp(pow(uv.y, .1), .3, 1.);
  direction *= (.1 + (1.1 - edge) * bump);

  direction *= (.4 + .6 * (1.0 - smoothstep(.5, 1., edge)));
  direction += .18 * (smoothstep(.1, .2, uv.y) * (1.0 - smoothstep(.2, .4, uv.y)));
  direction += .03 * (smoothstep(.1, .2, 1. - uv.y) * (1.0 - smoothstep(.2, .4, 1. - uv.y)));

  direction *= (.5 + .5 * pow(uv.y, 2.));
  direction *= cycleWidth;
  direction -= t;


  float colorDispersion = (1. - bump);
  colorDispersion = clamp(colorDispersion, 0., 1.);
  float dispersionRed = colorDispersion;
  dispersionRed += .03 * bump * noise;
  dispersionRed += 5. * (smoothstep(-.1, .2, uv.y) * (1.0 - smoothstep(.1, .5, uv.y))) * (smoothstep(.4, .6, bump) * (1.0 - smoothstep(.4, 1., bump)));
  dispersionRed -= diagBLtoTR;

  float dispersionBlue = colorDispersion;
  dispersionBlue *= 1.3;
  dispersionBlue += (smoothstep(0., .4, uv.y) * (1.0 - smoothstep(.1, .8, uv.y))) * (smoothstep(.4, .6, bump) * (1.0 - smoothstep(.4, .8, bump)));
  dispersionBlue -= .2 * edge;

  dispersionRed *= (u_shiftRed / 20.);
  dispersionBlue *= (u_shiftBlue / 20.);

  float blur = 0.;
  float rExtraBlur = 0.;
  float gExtraBlur = 0.;
  if (u_isImage == true) {
    float softness = 0.05 * u_softness;
    blur = softness + .5 * smoothstep(1., 10., u_repetition) * smoothstep(.0, 1., edge);
    float smallCanvasT = 1.0 - smoothstep(100., 500., min(u_resolution.x, u_resolution.y));
    blur += smallCanvasT * smoothstep(.0, 1., edge);
    rExtraBlur = softness * (0.05 + .1 * (u_shiftRed / 20.) * bump);
    gExtraBlur = softness * 0.05 / max(0.001, abs(1. - diagBLtoTR));
  } else {
    blur = u_softness / 15. + .3 * contour;
  }

  vec3 w = vec3(thin_strip_1_width, thin_strip_2_width, wide_strip_ratio);
  w[1] -= .02 * smoothstep(.0, 1., edge + bump);
  float stripe_r = fract(direction + dispersionRed);
  float r = getColorChanges(color1.r, color2.r, stripe_r, w, blur + fwidth(stripe_r) + rExtraBlur, bump, u_colorTint.r);
  float stripe_g = fract(direction);
  float g = getColorChanges(color1.g, color2.g, stripe_g, w, blur + fwidth(stripe_g) + gExtraBlur, bump, u_colorTint.g);
  float stripe_b = fract(direction - dispersionBlue);
  float b = getColorChanges(color1.b, color2.b, stripe_b, w, blur + fwidth(stripe_b), bump, u_colorTint.b);

  color = vec3(r, g, b);
  color *= opacity;

  vec3 bgColor = u_colorBack.rgb * u_colorBack.a;
  color = color + bgColor * (1. - opacity);
  opacity = opacity + u_colorBack.a * (1. - opacity);

  
  color += 1. / 256. * (fract(sin(dot(.014 * gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453123) - .5);


  fragColor = vec4(color, opacity);
}
`,y=`#version 300 es
precision mediump float;

layout(location = 0) in vec4 a_position;

uniform vec2 u_resolution;
uniform float u_pixelRatio;
uniform float u_imageAspectRatio;
uniform float u_originX;
uniform float u_originY;
uniform float u_worldWidth;
uniform float u_worldHeight;
uniform float u_fit;
uniform float u_scale;
uniform float u_rotation;
uniform float u_offsetX;
uniform float u_offsetY;

out vec2 v_objectUV;
out vec2 v_objectBoxSize;
out vec2 v_responsiveUV;
out vec2 v_responsiveBoxGivenSize;
out vec2 v_patternUV;
out vec2 v_patternBoxSize;
out vec2 v_imageUV;

vec3 getBoxSize(float boxRatio, vec2 givenBoxSize) {
  vec2 box = vec2(0.);
  // fit = none
  box.x = boxRatio * min(givenBoxSize.x / boxRatio, givenBoxSize.y);
  float noFitBoxWidth = box.x;
  if (u_fit == 1.) { // fit = contain
    box.x = boxRatio * min(u_resolution.x / boxRatio, u_resolution.y);
  } else if (u_fit == 2.) { // fit = cover
    box.x = boxRatio * max(u_resolution.x / boxRatio, u_resolution.y);
  }
  box.y = box.x / boxRatio;
  return vec3(box, noFitBoxWidth);
}

void main() {
  gl_Position = a_position;

  vec2 uv = gl_Position.xy * .5;
  vec2 boxOrigin = vec2(.5 - u_originX, u_originY - .5);
  vec2 givenBoxSize = vec2(u_worldWidth, u_worldHeight);
  givenBoxSize = max(givenBoxSize, vec2(1.)) * u_pixelRatio;
  float r = u_rotation * 3.14159265358979323846 / 180.;
  mat2 graphicRotation = mat2(cos(r), sin(r), -sin(r), cos(r));
  vec2 graphicOffset = vec2(-u_offsetX, u_offsetY);


  // ===================================================

  float fixedRatio = 1.;
  vec2 fixedRatioBoxGivenSize = vec2(
  (u_worldWidth == 0.) ? u_resolution.x : givenBoxSize.x,
  (u_worldHeight == 0.) ? u_resolution.y : givenBoxSize.y
  );

  v_objectBoxSize = getBoxSize(fixedRatio, fixedRatioBoxGivenSize).xy;
  vec2 objectWorldScale = u_resolution.xy / v_objectBoxSize;

  v_objectUV = uv;
  v_objectUV *= objectWorldScale;
  v_objectUV += boxOrigin * (objectWorldScale - 1.);
  v_objectUV += graphicOffset;
  v_objectUV /= u_scale;
  v_objectUV = graphicRotation * v_objectUV;

  // ===================================================

  v_responsiveBoxGivenSize = vec2(
  (u_worldWidth == 0.) ? u_resolution.x : givenBoxSize.x,
  (u_worldHeight == 0.) ? u_resolution.y : givenBoxSize.y
  );
  float responsiveRatio = v_responsiveBoxGivenSize.x / v_responsiveBoxGivenSize.y;
  vec2 responsiveBoxSize = getBoxSize(responsiveRatio, v_responsiveBoxGivenSize).xy;
  vec2 responsiveBoxScale = u_resolution.xy / responsiveBoxSize;

  v_responsiveUV = uv;
  v_responsiveUV *= responsiveBoxScale;
  v_responsiveUV += boxOrigin * (responsiveBoxScale - 1.);
  v_responsiveUV += graphicOffset;
  v_responsiveUV /= u_scale;
  v_responsiveUV.x *= responsiveRatio;
  v_responsiveUV = graphicRotation * v_responsiveUV;
  v_responsiveUV.x /= responsiveRatio;

  // ===================================================

  float patternBoxRatio = givenBoxSize.x / givenBoxSize.y;
  vec2 patternBoxGivenSize = vec2(
  (u_worldWidth == 0.) ? u_resolution.x : givenBoxSize.x,
  (u_worldHeight == 0.) ? u_resolution.y : givenBoxSize.y
  );
  patternBoxRatio = patternBoxGivenSize.x / patternBoxGivenSize.y;

  vec3 boxSizeData = getBoxSize(patternBoxRatio, patternBoxGivenSize);
  v_patternBoxSize = boxSizeData.xy;
  float patternBoxNoFitBoxWidth = boxSizeData.z;
  vec2 patternBoxScale = u_resolution.xy / v_patternBoxSize;

  v_patternUV = uv;
  v_patternUV += graphicOffset / patternBoxScale;
  v_patternUV += boxOrigin;
  v_patternUV -= boxOrigin / patternBoxScale;
  v_patternUV *= u_resolution.xy;
  v_patternUV /= u_pixelRatio;
  if (u_fit > 0.) {
    v_patternUV *= (patternBoxNoFitBoxWidth / v_patternBoxSize.x);
  }
  v_patternUV /= u_scale;
  v_patternUV = graphicRotation * v_patternUV;
  v_patternUV += boxOrigin / patternBoxScale;
  v_patternUV -= boxOrigin;
  // x100 is a default multiplier between vertex and fragmant shaders
  // we use it to avoid UV presision issues
  v_patternUV *= .01;

  // ===================================================

  vec2 imageBoxSize;
  if (u_fit == 1.) { // contain
    imageBoxSize.x = min(u_resolution.x / u_imageAspectRatio, u_resolution.y) * u_imageAspectRatio;
  } else if (u_fit == 2.) { // cover
    imageBoxSize.x = max(u_resolution.x / u_imageAspectRatio, u_resolution.y) * u_imageAspectRatio;
  } else {
    imageBoxSize.x = min(10.0, 10.0 / u_imageAspectRatio * u_imageAspectRatio);
  }
  imageBoxSize.y = imageBoxSize.x / u_imageAspectRatio;
  vec2 imageBoxScale = u_resolution.xy / imageBoxSize;

  v_imageUV = uv;
  v_imageUV *= imageBoxScale;
  v_imageUV += boxOrigin * (imageBoxScale - 1.);
  v_imageUV += graphicOffset;
  v_imageUV /= u_scale;
  v_imageUV.x *= u_imageAspectRatio;
  v_imageUV = graphicRotation * v_imageUV;
  v_imageUV.x /= u_imageAspectRatio;

  v_imageUV += .5;
  v_imageUV.y = 1. - v_imageUV.y;
}`,b=v;function x(e,t,n){let r=e.createShader(t);if(!r)throw Error(`metal-fx: gl.createShader returned null`);if(e.shaderSource(r,n),e.compileShader(r),!e.getShaderParameter(r,e.COMPILE_STATUS)){let t=e.getShaderInfoLog(r);throw e.deleteShader(r),Error(`metal-fx: shader compile failed: ${t??`(no info log)`}`)}return r}function S(e,t,n){let r=e.createProgram();if(!r)throw Error(`metal-fx: gl.createProgram returned null`);if(e.attachShader(r,t),e.attachShader(r,n),e.linkProgram(r),!e.getProgramParameter(r,e.LINK_STATUS)){let t=e.getProgramInfoLog(r);throw e.deleteProgram(r),Error(`metal-fx: program link failed: ${t??`(no info log)`}`)}return r}var C=140,w=40,T=1.6,E=1.3,D=null,O=null;function k(){var e;if(O!==null)return O;if(typeof document>`u`)return O=!1;try{let t=document.createElement(`canvas`).getContext(`webgl2`);O=!!t,(e=t?.getExtension(`WEBGL_lose_context`))==null||e.loseContext()}catch{O=!1}return O}var A=null;function j(e){A=e}var M=[`u_resolution`,`u_time`,`u_pixelRatio`,`u_colorBack`,`u_colorTint`,`u_repetition`,`u_softness`,`u_shiftRed`,`u_shiftBlue`,`u_distortion`,`u_contour`,`u_angle`,`u_shape`,`u_isImage`,`u_image`,`u_originX`,`u_originY`,`u_worldWidth`,`u_worldHeight`,`u_fit`,`u_scale`,`u_rotation`,`u_offsetX`,`u_offsetY`,`u_imageAspectRatio`];function N(e){e.enable(e.BLEND),e.blendFunc(e.ONE,e.ONE_MINUS_SRC_ALPHA);let t=S(e,x(e,e.VERTEX_SHADER,y),x(e,e.FRAGMENT_SHADER,b));e.useProgram(t);let n=e.createBuffer();if(!n)throw Error(`metal-fx: gl.createBuffer returned null`);e.bindBuffer(e.ARRAY_BUFFER,n),e.bufferData(e.ARRAY_BUFFER,new Float32Array([-1,-1,1,-1,-1,1,-1,1,1,-1,1,1]),e.STATIC_DRAW);let r=e.getAttribLocation(t,`a_position`);e.enableVertexAttribArray(r),e.vertexAttribPointer(r,2,e.FLOAT,!1,0,0);let i={};for(let n of M)i[n]=e.getUniformLocation(t,n);let a=e.createTexture();return a&&(e.activeTexture(e.TEXTURE0),e.bindTexture(e.TEXTURE_2D,a),e.texImage2D(e.TEXTURE_2D,0,e.RGBA,1,1,0,e.RGBA,e.UNSIGNED_BYTE,new Uint8Array([0,0,0,255])),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MIN_FILTER,e.LINEAR),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_MAG_FILTER,e.LINEAR),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_WRAP_S,e.CLAMP_TO_EDGE),e.texParameteri(e.TEXTURE_2D,e.TEXTURE_WRAP_T,e.CLAMP_TO_EDGE),i.u_image&&e.uniform1i(i.u_image,0)),{program:t,buffer:n,uniforms:i,dummyTexture:a}}function P(){if(D)return D;let e=Math.min(h,typeof window<`u`&&window.devicePixelRatio||1),t=Math.round(m*e),n=typeof OffscreenCanvas<`u`,r,i;if(n)r=new OffscreenCanvas(t,t),i=r.getContext(`webgl2`,{alpha:!0,premultipliedAlpha:!0,antialias:!1});else{let e=document.createElement(`canvas`);e.width=t,e.height=t,i=e.getContext(`webgl2`,{alpha:!0,premultipliedAlpha:!0,antialias:!1,preserveDrawingBuffer:!0}),r=e}if(!i)throw Error(`metal-fx: WebGL2 not supported`);let{program:a,buffer:o,uniforms:s,dummyTexture:c}=N(i);return r.addEventListener(`webglcontextlost`,e=>{e.preventDefault(),D&&(D.contextLost=!0)},!1),r.addEventListener(`webglcontextrestored`,()=>{if(!D)return;let e=N(D.gl);D.program=e.program,D.buffer=e.buffer,D.uniforms=e.uniforms,D.dummyTexture=e.dummyTexture,D.presetDirty=!0,D.contextLost=!1,A?.()},!1),D={glCanvas:r,gl:i,program:a,buffer:o,uniforms:s,dummyTexture:c,preset:_.chromatic.modes.dark,presetDirty:!0,contextLost:!1,useOffscreen:n,frameBitmap:null,startMs:performance.now(),pausedMs:0,pausedAtMs:null,rafId:0,dpr:e,instances:new Set,frameCount:0,glowQueue:[],glowIdx:0,glowSkip:0,glowPixels:new Uint8Array(t*t*4),glowPixelsW:t,glowPixelsH:t},D}function F(){var e;if(!D)return;let{gl:t,program:n,buffer:r,frameBitmap:i,dummyTexture:a}=D;try{i?.close(),t.deleteBuffer(r),t.deleteProgram(n),a&&t.deleteTexture(a),(e=t.getExtension(`WEBGL_lose_context`))==null||e.loseContext()}catch{}D=null}var I=0;function L(){if(!D)return;let e=performance.now();if(e-I<d)return;I=e;let{gl:t,glCanvas:n}=D,r=n.width,i=n.height;(D.glowPixelsW!==r||D.glowPixelsH!==i)&&(D.glowPixelsW=r,D.glowPixelsH=i,D.glowPixels=new Uint8Array(r*i*4)),t.readPixels(0,0,r,i,t.RGBA,t.UNSIGNED_BYTE,D.glowPixels)}var R={bx:0,by:0};function z(e,t,n){if(!D)return R.bx=0,R.by=0,R;let{glCanvas:r}=D,i=r.width,a=r.height,o=e.dpr,s=e.cssWidth*o,c=e.cssHeight*o,l=C*o,u=w*o,d=i/l*s/e.shaderScale,f=a/u*c/e.shaderScale;d>i&&(d=i),f>a&&(f=a);let p=(i-d)/2,m=(a-f)/2,h=p+t/e.cssWidth*d,g=m+n/e.cssHeight*f;return R.bx=Math.round(h),R.by=Math.round(a-1-g),R}var B={r:0,g:0,b:0,lum:0,count:0};function V(e,t,n,r,i,a){let o=Math.max(1,a|0),s=Math.max(0,r-o),c=Math.min(t,r+o+1),l=Math.max(0,i-o),u=Math.min(n,i+o+1);B.r=0,B.g=0,B.b=0,B.lum=0,B.count=0;for(let n=l;n<u;n++){let r=n*t;for(let t=s;t<c;t++){let n=(r+t)*4;B.r+=e[n],B.g+=e[n+1],B.b+=e[n+2],B.lum+=(.2126*e[n]+.7152*e[n+1]+.0722*e[n+2])/255,B.count++}}return B}var H={r:255,g:255,b:255};function U(e,t,n,r){if(!D)return 0;let i=z(e,t,n),a=V(D.glowPixels,D.glowPixelsW,D.glowPixelsH,i.bx,i.by,r);return a.count>0?a.lum/a.count:0}function ee(e,t,n,r){if(!D)return H.r=255,H.g=255,H.b=255,H;let i=z(e,t,n),a=V(D.glowPixels,D.glowPixelsW,D.glowPixelsH,i.bx,i.by,r);return a.count===0?(H.r=255,H.g=255,H.b=255,H):(H.r=a.r/a.count,H.g=a.g/a.count,H.b=a.b/a.count,H)}function te(e,t,n,r){if(!D)return H.r=255,H.g=255,H.b=255,H;let i=z(e,t,n),{glowPixels:a,glowPixelsW:o,glowPixelsH:s}=D,c=Math.max(1,r|0),l=Math.max(0,i.bx-c),u=Math.min(o,i.bx+c+1),d=Math.max(0,i.by-c),f=Math.min(s,i.by+c+1),p=-1;H.r=255,H.g=255,H.b=255;for(let e=d;e<f;e++){let t=e*o;for(let e=l;e<u;e++){let n=(t+e)*4,r=a[n],i=a[n+1],o=a[n+2],s=Math.max(r,i,o),c=(s>0?(s-Math.min(r,i,o))/s:0)*(.35+s/255*.65);c>p&&(p=c,H.r=r,H.g=i,H.b=o)}}return H}var ne=14,re=1.5,ie={x:0,y:0};function ae(e=512){return{xy:new Float32Array(e*2),n:0}}function oe(e,t,n,r,i,a,o=ae()){i=Math.max(0,Math.min(i,Math.min(n,r)/2));let s=60+Math.ceil(2*(n+r)/re)+8;o.xy.length<s*2&&(o.xy=new Float32Array(s*2));let c=o.xy,l=0,u=(e,t)=>{a?(a(e,t,ie),c[l*2]=ie.x,c[l*2+1]=ie.y):(c[l*2]=e,c[l*2+1]=t),l++},d=(e,t,n,r)=>{let i=Math.hypot(n-e,r-t),a=Math.max(1,Math.ceil(i/re));for(let i=0;i<a;i++){let o=i/a;u(e+(n-e)*o,t+(r-t)*o)}},f=(e,t,n,r)=>{for(let a=0;a<=ne;a++){let o=n+(r-n)*(a/ne);u(e+i*Math.cos(o),t+i*Math.sin(o))}};return d(e+i,t,e+n-i,t),f(e+n-i,t+i,-Math.PI/2,0),d(e+n,t+i,e+n,t+r-i),f(e+n-i,t+r-i,0,Math.PI/2),d(e+n-i,t+r,e+i,t+r),f(e+i,t+r-i,Math.PI/2,Math.PI),d(e,t+r-i,e,t+i),f(e+i,t+i,Math.PI,1.5*Math.PI),o.n=l,o}j(()=>{D&&D.instances.size>0&&D.pausedAtMs===null&&ke()}),typeof document<`u`&&document.addEventListener(`visibilitychange`,()=>{!D||D.pausedAtMs!==null||D.contextLost||(document.hidden?Ae():D.instances.size>0&&ke())});function se(e){let t=P(),n=e.hostCanvas.getContext(`2d`,{alpha:!0});if(!n)throw Error(`metal-fx: canvas 2D context unavailable`);let r=e.scale??1,i={canvas:e.hostCanvas,ctx:n,cssWidth:e.cssWidth,cssHeight:e.cssHeight,cornerRadius:e.cornerRadius,kind:e.kind,ringCssPx:e.ringCssPx??(e.kind===`circle`?2:1)*r,shaderScale:e.shaderScale??(e.kind===`circle`?E:T)*r,opacityMul:e.opacityMul??1,glowGain:e.glowGain??1,visible:!0,paused:e.paused??!1,everCopied:!1,frozen:null,dpr:typeof window<`u`&&window.devicePixelRatio||1,scale:r,onAfterFrame:e.onAfterFrame,onComposite:e.onComposite,onFirstCopy:e.onFirstCopy,mask:e.mask??null,deform:null,deformLayers:null,overscan:0,cursorLight:null,glowFast:!1,rawCanvas:null,wantRaw:!1,ringCanvas:null,wantRing:!1};return ye(i),t.instances.add(i),t.rafId===0&&t.pausedAtMs===null&&ke(),i}function ce(e){if(!D)return;D.instances.delete(e);let t=D.glowQueue.indexOf(e);t!==-1&&D.glowQueue.splice(t,1),D.instances.size===0&&(Ae(),F())}function le(e){D&&(D.glowQueue.includes(e)||D.glowQueue.push(e))}function ue(e){if(!D)return;let t=D.glowQueue.indexOf(e);t!==-1&&D.glowQueue.splice(t,1)}function de(e,t){let n=!1;t.mask!==void 0&&(e.mask=t.mask),t.cssWidth!==void 0&&t.cssWidth!==e.cssWidth&&(e.cssWidth=t.cssWidth,n=!0),t.cssHeight!==void 0&&t.cssHeight!==e.cssHeight&&(e.cssHeight=t.cssHeight,n=!0),t.cornerRadius!==void 0&&(e.cornerRadius=t.cornerRadius),t.scale!==void 0&&(e.scale=t.scale),t.kind!==void 0&&t.kind!==e.kind&&(e.kind=t.kind,t.shaderScale===void 0&&(e.shaderScale=(t.kind===`circle`?E:T)*e.scale),t.ringCssPx===void 0&&(e.ringCssPx=(t.kind===`circle`?2:1)*e.scale)),t.shaderScale!==void 0&&(e.shaderScale=t.shaderScale),t.ringCssPx!==void 0&&(e.ringCssPx=t.ringCssPx),t.opacityMul!==void 0&&(e.opacityMul=t.opacityMul),t.glowGain!==void 0&&(e.glowGain=t.glowGain),t.paused!==void 0&&t.paused!==e.paused&&(e.paused=t.paused,t.paused?Ce(e):e.frozen=null,!t.paused&&D&&D.rafId===0&&D.pausedAtMs===null&&!D.contextLost&&ke()),n&&ye(e)}function fe(e,t){e.visible=t,t&&D&&D.rafId===0&&D.pausedAtMs===null&&!D.contextLost&&ke()}function pe(e){return(typeof window<`u`&&window.devicePixelRatio||1)!==e.dpr&&(ye(e),we(e),!0)}var me=null;function he(e,t){let n=P();n.preset=me??_[e].modes[t],n.presetDirty=!0}var ge=null;function _e(e){ge=e}function ve(e,t){!ge||!D||!e.visible||e.paused||D.glowQueue.includes(e)&&(e.glowFast=!!ge(e,t))}function ye(e){e.dpr=typeof window<`u`&&window.devicePixelRatio||1;let t=e.overscan,n=Math.max(1,Math.round((e.cssWidth+2*t)*e.dpr)),r=Math.max(1,Math.round((e.cssHeight+2*t)*e.dpr));e.canvas.width!==n&&(e.canvas.width=n),e.canvas.height!==r&&(e.canvas.height=r);let i=e.canvas.style;t>0?(i.left=`${-t}px`,i.top=`${-t}px`,i.width=`calc(100% + ${2*t}px)`,i.height=`calc(100% + ${2*t}px)`,i.borderRadius=`0`):i.left!==``&&(i.left=``,i.top=``,i.width=`100%`,i.height=`100%`,i.borderRadius=``)}function be(e){let{ctx:t,dpr:n,canvas:r}=e,i=e.ringCssPx*n,a=r.width,o=r.height,s=Math.max(0,(e.cornerRadius-e.ringCssPx)*n);t.save(),t.globalCompositeOperation=`destination-out`,t.fillStyle=`#000`,t.beginPath(),t.roundRect(i,i,a-2*i,o-2*i,s),t.fill(),t.restore()}var xe=ae();function Se(e,t,n,r,i,a,o,s){let{xy:c,n:l}=oe(t,n,r,i,a,o,xe);e.beginPath();for(let t=0;t<l;t++)t===0?e.moveTo(c[0]*s,c[1]*s):e.lineTo(c[t*2]*s,c[t*2+1]*s);e.closePath()}function Ce(e){if(!D)return null;let t=D.frameBitmap??D.glCanvas,n=D.glCanvas.width,r=D.glCanvas.height;if(n<1||r<1)return null;let i=e.frozen;i||(i=document.createElement(`canvas`),e.frozen=i),(i.width!==n||i.height!==r)&&(i.width=n,i.height=r);let a=i.getContext(`2d`);return a?(a.clearRect(0,0,n,r),a.drawImage(t,0,0),i):(e.frozen=null,null)}function we(e){var t,n;if(!D)return;let r=(e.paused?e.frozen??Ce(e):null)??D.frameBitmap??D.glCanvas,i=e.dpr,a=e.canvas.width,o=e.canvas.height;if(a<1||o<1)return;let s=Math.max(1,Math.round(e.cssWidth*i)),c=Math.max(1,Math.round(e.cssHeight*i)),l=e.overscan*i,u=r.width,d=r.height,f=C*i,p=w*i,m=u/f*s/e.shaderScale,h=d/p*c/e.shaderScale;m>u&&(m=u),h>d&&(h=d);let g=Math.max(0,(u-m)/2),_=Math.max(0,(d-h)/2),v=e.opacityMul*D.preset.shaderOpacity,y=e.ctx;y.clearRect(0,0,a,o);let b=e.deform;if(e.mask){if(v<1&&(y.globalAlpha=v),y.drawImage(r,g,_,m,h,0,0,a,o),v<1&&(y.globalAlpha=1),e.wantRaw){let t=e.rawCanvas;t||(t=document.createElement(`canvas`),e.rawCanvas=t),(t.width!==a||t.height!==o)&&(t.width=a,t.height=o);let n=t.getContext(`2d`);n&&(n.clearRect(0,0,a,o),n.drawImage(e.canvas,0,0))}y.save(),y.globalCompositeOperation=`destination-in`,y.fillStyle=`#000`,e.mask(y,a,o,i),y.restore(),y.globalCompositeOperation=`source-over`}else if(!b)v<1&&(y.globalAlpha=v),y.drawImage(r,g,_,m,h,0,0,a,o),v<1&&(y.globalAlpha=1),be(e);else{let t=e.cssWidth,n=e.cssHeight,f=e.cornerRadius,p=e.ringCssPx,g=e.deformLayers;y.save(),y.translate(l,l);let _=s/m,x=c/h,S=Math.min(u,m*(s+2*l)/s),C=Math.min(d,h*(c+2*l)/c),w=Math.max(0,(u-S)/2),T=Math.max(0,(d-C)/2),E=S*_,D=C*x;if(v<1&&(y.globalAlpha=v),y.drawImage(r,w,T,S,C,s/2-E/2,c/2-D/2,E,D),v<1&&(y.globalAlpha=1),y.globalCompositeOperation=`destination-in`,Se(y,0,0,t,n,f,b,i),y.fillStyle=`#000`,y.fill(),y.globalCompositeOperation=`destination-out`,Se(y,p,p,t-2*p,n-2*p,Math.max(0,f-p),b,i),y.fill(),e.wantRing){let u=e.ringCanvas;u||(u=document.createElement(`canvas`),e.ringCanvas=u),(u.width!==a||u.height!==o)&&(u.width=a,u.height=o);let d=u.getContext(`2d`);d&&(d.setTransform(1,0,0,1,0,0),d.globalCompositeOperation=`source-over`,d.clearRect(0,0,a,o),d.translate(l,l),v<1&&(d.globalAlpha=v),d.drawImage(r,w,T,S,C,s/2-E/2,c/2-D/2,E,D),d.globalAlpha=1,d.globalCompositeOperation=`destination-out`,Se(d,p,p,t-2*p,n-2*p,Math.max(0,f-p),b,i),d.fillStyle=`#000`,d.fill(),d.globalCompositeOperation=`source-over`,d.setTransform(1,0,0,1,0,0))}if(g!=null&&g.hairline){let e=g.hairline;y.globalCompositeOperation=`destination-over`,Se(y,e.inset,e.inset,t-2*e.inset,n-2*e.inset,Math.max(0,f-e.inset),b,i),y.lineWidth=e.width*i,y.strokeStyle=e.color,y.stroke()}if(g!=null&&g.fill&&(y.globalCompositeOperation=`destination-over`,Se(y,0,0,t,n,f,b,i),y.fillStyle=g.fill,y.fill()),g!=null&&g.rim){let e=g.rim;y.globalCompositeOperation=`source-over`,y.save(),Se(y,0,0,t,n,f,b,i),y.clip();let r=e.inset+e.width/2;Se(y,r,r,t-2*r,n-2*r,Math.max(0,f-r),b,i),y.lineWidth=e.width*i,y.strokeStyle=e.color,y.stroke(),y.restore()}y.restore(),y.globalCompositeOperation=`source-over`}if((t=e.onComposite)==null||t.call(e),e.onFirstCopy){let t=e.onFirstCopy;e.onFirstCopy=void 0,t()}(n=e.onAfterFrame)==null||n.call(e)}function Te(){if(!D)return;let{gl:e,uniforms:t,preset:n,glCanvas:r,dpr:i}=D;t.u_resolution&&e.uniform2f(t.u_resolution,r.width,r.height),t.u_pixelRatio&&e.uniform1f(t.u_pixelRatio,i),t.u_colorBack&&e.uniform4fv(t.u_colorBack,o(n.colorBack)),t.u_colorTint&&e.uniform4fv(t.u_colorTint,o(n.colorTint)),t.u_repetition&&e.uniform1f(t.u_repetition,n.repetition),t.u_softness&&e.uniform1f(t.u_softness,n.softness),t.u_shiftRed&&e.uniform1f(t.u_shiftRed,n.shiftRed),t.u_shiftBlue&&e.uniform1f(t.u_shiftBlue,n.shiftBlue),t.u_distortion&&e.uniform1f(t.u_distortion,n.distortion),t.u_contour&&e.uniform1f(t.u_contour,n.contour),t.u_angle&&e.uniform1f(t.u_angle,n.angle),t.u_shape&&e.uniform1f(t.u_shape,n.shape),t.u_isImage&&e.uniform1i(t.u_isImage,0),t.u_imageAspectRatio&&e.uniform1f(t.u_imageAspectRatio,1),t.u_originX&&e.uniform1f(t.u_originX,n.originX),t.u_originY&&e.uniform1f(t.u_originY,n.originY),t.u_worldWidth&&e.uniform1f(t.u_worldWidth,n.worldWidth),t.u_worldHeight&&e.uniform1f(t.u_worldHeight,n.worldHeight),t.u_fit&&e.uniform1f(t.u_fit,n.fit),t.u_scale&&e.uniform1f(t.u_scale,n.scale),t.u_rotation&&e.uniform1f(t.u_rotation,n.rotation),t.u_offsetX&&e.uniform1f(t.u_offsetX,n.offsetX),t.u_offsetY&&e.uniform1f(t.u_offsetY,n.offsetY),D.presetDirty=!1}function Ee(e){if(!D)return;let{gl:t,uniforms:n,preset:r,glCanvas:i}=D,a=(e-D.startMs-D.pausedMs)/1e3*r.speed;t.viewport(0,0,i.width,i.height),t.clearColor(0,0,0,0),t.clear(t.COLOR_BUFFER_BIT),D.presetDirty&&Te(),n.u_time&&t.uniform1f(n.u_time,a),t.drawArrays(t.TRIANGLES,0,6),D.frameCount++}var De=0;function Oe(e){var t;if(!D)return;if(D.contextLost){D.rafId=0;return}let n=!1;for(let e of D.instances)if(e.visible&&(!e.paused||!e.everCopied)){n=!0;break}if(!n)D.rafId=0;else if(D.rafId=requestAnimationFrame(Oe),e-De<l){if(ge)for(let t of D.glowQueue)t.glowFast&&t.visible&&!t.paused&&(t.glowFast=!!ge(t,e))}else{De=e,Ee(e),L(),D.useOffscreen&&((t=D.frameBitmap)==null||t.close(),D.frameBitmap=D.glCanvas.transferToImageBitmap());for(let e of D.instances)e.visible&&(e.paused&&e.everCopied||(we(e),e.everCopied=!0));if(ge&&D.glowQueue.length>0&&++D.glowSkip%f===0)for(let t of D.glowQueue)t.visible&&!t.paused&&(t.glowFast=!!ge(t,e))}}function ke(){!D||D.rafId!==0||(D.rafId=requestAnimationFrame(Oe))}function Ae(){D&&(D.rafId!==0&&cancelAnimationFrame(D.rafId),D.rafId=0)}var je={linear:e=>e,smoothstep:e=>e*e*(3-2*e)};function Me(e,t,n,r=je.linear){return{from:e,to:t,dur:n,ease:r,startMs:-1,val:e,done:!1}}function Ne(e,t){e.startMs=t,e.val=e.from,e.done=!1}function Pe(e,t){if(e.done||e.startMs<0)return e.val;let n=Math.min(1,(t-e.startMs)/e.dur);return e.val=e.from+(e.to-e.from)*e.ease(n),n>=1&&(e.done=!0),e.val}var W={...Object.freeze({haloOpMul:2,extraIntensity:3.51,peakOp:.85,baseOp:.34,inset:1.5,extraOutward:1,wanderRange:15,wanderLerp:.0075,fadeRate:.00875,lumLo:.08,lumHi:.32,minDwellMs:1500,relocFadeMs:300,relocFadeOutMs:450,pointGain:2.5,haloHalfLen:7.8,extraHalfLen:9.13952/3,haloStrokeXl:26.4,haloStrokeLg:15.6,haloStrokeMd:7.2,haloStrokeSm:3,haloBlurXl:8.4,haloBlurLg:4.8,haloBlurMd:2.1,haloBlurSm:.9,haloOpXl:.385,haloOpLg:.595,haloOpMd:.7,haloOpSm:.7,extraStrokeOuter:4/3,extraStrokeCore:2/3,extraBlurOuter:2/3,extraBlurCore:1.35/3,extraFadeR:13/3,extraOpOuter:.85})},Fe=new Set;function Ie(e){return Fe.add(e),()=>{Fe.delete(e)}}var Le={...Object.freeze({enabled:!0,reach:56,fadeMs:200,cursor:!0,cursorDistance:186,cursorStrength:3.35,cursorDiffuse:1.4,cursorFalloff:37,cursorDepth:.4,cursorEdge:0,cursorReach:11.5,cursorBlur:.5,cursorZoom:3,spill:!1,spillRadius:48,spillStrength:.55,spillOffset:.35,spillLumGain:.7,spillSaturation:1.3,spillInside:.5,spillBlur:0,catchLight:!1,catchFollow:.25,catchGain:1})},Re=!1,ze=0,Be=0,Ve=0,He=!1,Ue=0,We=0,Ge=NaN,Ke=NaN,qe=0,Je=0,Ye=0,Xe=0,G=null,K={d:0,nx:0,ny:0,k:1,left:0,top:0},Ze={x:0,y:0},Qe={r:255,g:255,b:255},$e=null,et=``,tt=-1,nt=-1,rt=!1;function it(){Ve++,ct()}function at(){Ve=Math.max(0,Ve-1),Ve===0&&lt()}var ot=e=>typeof window.matchMedia==`function`&&window.matchMedia(e).matches;function st(){if(Re||performance.now()<ze||1)return!1;let e=window.visualViewport;return!(e&&Math.abs(e.scale-1)>.001)}function ct(){He||Ve===0||typeof document>`u`||ot(`(pointer: fine)`)&&(He=!0,document.addEventListener(`pointermove`,ft,{passive:!0}),document.addEventListener(`pointerleave`,mt),document.addEventListener(`pointercancel`,mt),document.addEventListener(`keydown`,pt,{passive:!0}),document.addEventListener(`visibilitychange`,mt),window.addEventListener(`blur`,mt))}function lt(){He&&(He=!1,document.removeEventListener(`pointermove`,ft),document.removeEventListener(`pointerleave`,mt),document.removeEventListener(`pointercancel`,mt),document.removeEventListener(`keydown`,pt),document.removeEventListener(`visibilitychange`,mt),window.removeEventListener(`blur`,mt),Ue!==0&&(cancelAnimationFrame(Ue),Ue=0),G&&=(G.cursorLight=null,null),Ye=0,Xe=0,$e&&($e.remove(),$e=null,et=``,tt=-1,nt=-1,rt=!1),jt(),_t&&=(_t.remove(),null))}var ut=!0,dt=!1;function ft(e){ut=e.pointerType===`mouse`||e.pointerType===``,dt=!1,Ge=qe=e.clientX,Ke=Je=e.clientY,vt&&_t&&(ut&&kt(Ge,Ke)||jt()),ht()}function pt(){dt=!0,jt()}function mt(){Ge=Ke=NaN,ht()}function ht(){!He||Ue!==0||(We=performance.now(),Ue=requestAnimationFrame(Pt))}function gt(e,t,n,r,i,a,o){let s=a===`circle`?Math.min(n,r)/2:Math.max(0,Math.min(i,Math.min(n,r)/2)),c=n/2,l=r/2,u=Math.max(0,n/2-s),d=Math.max(0,r/2-s),f=Math.max(-u,Math.min(u,e-c)),p=Math.max(-d,Math.min(d,t-l)),m=e-c-f,h=t-l-p,g=Math.hypot(m,h);if(g>1e-6)return o.x=c+f+m/g*s,o.y=l+p+h/g*s,g-s;let _=e,v=n-e,y=t,b=r-t,x=Math.min(_,v,y,b);return x===_?(o.x=0,o.y=t):x===v?(o.x=n,o.y=t):x===y?(o.x=e,o.y=0):(o.x=e,o.y=r),-x}var _t=null,vt=!1,yt=!1,bt=``,xt=null,St=``,Ct=/^(INPUT|TEXTAREA|SELECT)$/,wt=new WeakMap,Tt=0,Et=null;function Dt(e){let t=e;for(;t&&t!==document.body;){if(Ct.test(t.tagName)||t.isContentEditable)return!0;t=t.parentElement}return!1}function Ot(){if(_t)return!0;let e=document.createElement(`div`);e.className=`metal-fx-cursor`,e.setAttribute(`aria-hidden`,`true`),e.style.cssText=`position:fixed;left:0;top:0;pointer-events:none;z-index:2147483001;will-change:transform;transform-origin:0 0;display:none`;let t=document.createElement(`canvas`);t.style.display=`block`,e.appendChild(t),document.body.appendChild(e);let n=t.getContext(`2d`),r=document.createElement(`canvas`).getContext(`2d`);return!n||!r?(e.remove(),!1):(_t=e,!0)}function kt(e,t,n=!1){let r=performance.now();if(!n&&yt&&r-Tt<12)return!0;Tt=r;let i=document.elementFromPoint(e,t);if(!i)return At(),!1;if(i===Et&&yt)return!0;Et=i;let a=wt.get(i);if(a===void 0){if(a=!Dt(i),a){let e=getComputedStyle(i).cursor;a=e===`auto`||e==="default"||e===`none`}wt.set(i,a)}if(!a)return At(),!1;if(!yt){let e=document.documentElement;bt=e.style.cursor,e.style.cursor=`none`,yt=!0}return i!==xt&&(xt&&(xt.style.cursor=St,xt=null,St=``),getComputedStyle(i).cursor!==`none`&&(xt=i,St=i.style.cursor,i.style.cursor=`none`)),!0}function At(){xt&&(xt.isConnected&&(xt.style.cursor=St),xt=null,St=``),yt&&(document.documentElement.style.cursor=bt,yt=!1,bt=``),Et=null,wt=new WeakMap}function jt(){At(),_t&&vt&&(_t.style.display=`none`,vt=!1)}function Mt(){if($e)return $e;let e=document.createElement(`div`);return e.className=`metal-fx-cursor-spill`,e.setAttribute(`aria-hidden`,`true`),e.style.cssText=`position:fixed;left:0;top:0;pointer-events:none;z-index:2147483000;border-radius:50%;mix-blend-mode:plus-lighter;will-change:transform,opacity;opacity:0;display:none`,document.body.appendChild(e),$e=e,e}function Nt(){!$e||!rt||($e.style.display=`none`,$e.style.opacity=`0`,rt=!1)}function Pt(e){if(Ue=0,!He)return;let t=performance.now();try{Ft(e)}catch(e){Re=!0,jt(),Nt(),G&&=(G.cursorLight=null,null),typeof console<`u`&&console.warn(`metal-fx: cursor light disabled after error`,e);return}performance.now()-t>6?++Be>=20&&(Be=0,ze=performance.now()+5e3,jt()):Be>0&&Be--}function Ft(e){let t=Le,n=Math.min(.05,Math.max(.001,(e-We)/1e3));We=e;let r=null,i=0,a=0;if(t.enabled&&D&&!Number.isNaN(Ge)){let e=1/0,n=Math.max(1,t.reach),o=t.cursor&&st()?Math.max(1,t.cursorDistance):0,s=Math.max(n,o);for(let t of D.instances){if(!t.visible||!t.canvas.isConnected)continue;let n=t.canvas.getBoundingClientRect();if(n.width<=0)continue;let i=t.overscan,a=n.width/(t.cssWidth+2*i),o=n.left+i*a,c=n.top+i*a,l=s*a;if(Ge<o-l||Ge>o+t.cssWidth*a+l||Ke<c-l||Ke>c+t.cssHeight*a+l)continue;let u=gt((Ge-o)/a,(Ke-c)/a,t.cssWidth,t.cssHeight,t.cornerRadius,t.kind,Ze),d=Math.abs(u);d<=s&&d<e&&(e=d,r=t,K.d=u,K.nx=Ze.x,K.ny=Ze.y,K.k=a,K.left=o,K.top=c)}if(r){if(e<=n){let t=1-e/n;i=t*t*(3-2*t)}e<=o&&(a=Math.min(1,(1-e/o)*3)),r.mask&&(K.nx=r.cssWidth/2,K.ny=r.cssHeight/2,r.wantRaw=!0)}}let o=1-Math.exp(-(n*1e3)/(Math.max(1,t.fadeMs)/3));if(Ye+=(i-Ye)*o,Xe+=(a-Xe)*o,r&&r!==G&&(G&&(G.cursorLight=null,ve(G,e)),G=r),!r&&Ye<.002&&Xe<.002)Ye=0,Xe=0,G&&=(G.cursorLight=null,ve(G,e),null),Nt(),jt();else if(G){if(t.catchLight){let e=G.cursorLight??(G.cursorLight={x:0,y:0,w:0});e.x=K.nx,e.y=K.ny,e.w=Ye}else G.cursorLight&&(G.cursorLight=null);if(ve(G,e),t.cursor&&Xe>.002&&ut&&!dt&&!Number.isNaN(Ge)&&st()&&Ot()&&kt(Ge,Ke)||jt(),t.spill){let e=Mt(),n=ee(G,K.nx,K.ny,2),r=U(G,K.nx,K.ny,3),i=Math.max(n.r,n.g,n.b)||1,a=s(n.r*255/i,n.g*255/i,n.b*255/i),[o,l,u]=c(a[0],Math.min(1,a[1]*t.spillSaturation),1);Qe.r+=(o-Qe.r)*.15,Qe.g+=(l-Qe.g)*.15,Qe.b+=(u-Qe.b)*.15;let d=Math.round(Qe.r/6)*6,f=Math.round(Qe.g/6)*6,p=Math.round(Qe.b/6)*6,m=`radial-gradient(closest-side, rgba(${d},${f},${p},1) 0%, rgba(${d},${f},${p},0.35) 45%, rgba(${d},${f},${p},0) 100%)`;m!==et&&(et=m,e.style.background=m);let h=Math.max(1,t.spillRadius*K.k);h!==tt&&(tt=h,e.style.width=`${(2*h).toFixed(1)}px`,e.style.height=`${(2*h).toFixed(1)}px`),t.spillBlur!==nt&&(nt=t.spillBlur,e.style.filter=t.spillBlur>0?`blur(${t.spillBlur}px)`:``);let g=K.left+K.nx*K.k,_=K.top+K.ny*K.k,v=qe+(g-qe)*t.spillOffset,y=Je+(_-Je)*t.spillOffset;e.style.transform=`translate3d(${(v-h).toFixed(2)}px,${(y-h).toFixed(2)}px,0)`;let b=Math.min(1,Math.max(0,r/.3)),x=1-t.spillLumGain+t.spillLumGain*b,S=K.d<0?t.spillInside:1,C=Math.max(0,Math.min(1,t.spillStrength*Ye*x*S));rt||=(e.style.display=``,!0),e.style.opacity=C.toFixed(3)}else Nt();Ue=requestAnimationFrame(Pt)}}var It=new Map;function Lt(e,t){let n=Math.sqrt(12*e*e/t+1),r=Math.floor(n);r%2==0&&r--;let i=r+2,a=(12*e*e-t*r*r-4*t*r-3*t)/(-4*r-4),o=Math.round(a),s=[];for(let e=0;e<t;e++)s.push(e<o?r:i);return s}function Rt(e,t,n,r,i){let a=1/(i+i+1);for(let o=0;o<r;o++){let r=o*n,s=0;for(let t=-i;t<=i;t++)s+=e[r+Math.min(n-1,Math.max(0,t))];for(let o=0;o<n;o++){t[r+o]=s*a;let c=r+Math.max(0,o-i),l=r+Math.min(n-1,o+i+1);s+=e[l]-e[c]}}}function zt(e,t,n,r,i){let a=1/(i+i+1);for(let o=0;o<n;o++){let s=0;for(let t=-i;t<=i;t++)s+=e[Math.min(r-1,Math.max(0,t))*n+o];for(let c=0;c<r;c++){t[c*n+o]=s*a;let l=Math.max(0,c-i)*n+o,u=Math.min(r-1,c+i+1)*n+o;s+=e[u]-e[l]}}}function Bt(e,t,n,r){if(r<=.05)return e;let i=new Float32Array(e.length),a=e;for(let e of Lt(r,3)){let r=(e-1)/2;Rt(a,i,t,n,r),zt(i,a,t,n,r)}return a}function Vt(e,t,n,r,i,a,o){let s=document.createElement(`canvas`);s.width=n,s.height=r;let c=s.getContext(`2d`,{willReadFrequently:!0}),l=new Float32Array(n*r);if(!c)return l;c.scale(i,i),c.strokeStyle=`#fff`,c.lineCap=`round`,c.lineJoin=`round`,c.lineWidth=t,c.beginPath(),c.moveTo(a-e,o),c.lineTo(a+e,o),c.stroke();let u=c.getImageData(0,0,n,r).data;for(let e=0,t=3;e<l.length;e++,t+=4)l[e]=u[t]/255;return l}function Ht(e,t,n,r,i){let a=0;for(let t of e)a=Math.max(a,(t.stroke/2+3*t.blur)*n);let o=Math.ceil(a)+1,s=2*t+2*o,c=2*o,l=Math.ceil(s*r),u=Math.ceil(c*r),d=new Float32Array(l*u);for(let i of e){let e=Vt(t,i.stroke*n,l,u,r,o,o);e=Bt(e,l,u,i.blur*n*r);let a=i.opacity;for(let t=0;t<d.length;t++){let n=e[t]*a;d[t]=d[t]+n*(1-d[t])}}if(i>0){let e=o*r,t=o*r,a=i*n*r;for(let n=0;n<u;n++)for(let r=0;r<l;r++){let i=Math.hypot(r+.5-e,n+.5-t)/a,o;o=i<=.3?1:i<=.65?1-(i-.3)/.35*.75:i<1?.25*(1-(i-.65)/.35):0,d[n*l+r]*=o}}let f=document.createElement(`canvas`);f.width=l,f.height=u;let p=f.getContext(`2d`),m=new Uint8ClampedArray(l*u);for(let e=0;e<d.length;e++)m[e]=Math.round(Math.min(1,d[e])*255);if(p){let e=p.createImageData(l,u),t=e.data;for(let e=0,n=0;e<d.length;e++,n+=4)t[n]=255,t[n+1]=255,t[n+2]=255,t[n+3]=m[e];p.putImageData(e,0,0)}return{canvas:f,alpha:m,w:s,h:c,ax:o,ay:o}}function Ut(){return[W.haloStrokeXl,W.haloStrokeLg,W.haloStrokeMd,W.haloStrokeSm,W.haloBlurXl,W.haloBlurLg,W.haloBlurMd,W.haloBlurSm,W.haloOpXl,W.haloOpLg,W.haloOpMd,W.haloOpSm,W.extraStrokeOuter,W.extraStrokeCore,W.extraBlurOuter,W.extraBlurCore,W.extraFadeR,W.extraOpOuter].join(`,`)}function Wt(e,t,n){let r=`h|${e.toFixed(2)}|${t}|${n}|${Ut()}`,i=It.get(r);return i||(i=Ht([{stroke:W.haloStrokeXl,blur:W.haloBlurXl,opacity:W.haloOpXl},{stroke:W.haloStrokeLg,blur:W.haloBlurLg,opacity:W.haloOpLg},{stroke:W.haloStrokeMd,blur:W.haloBlurMd,opacity:W.haloOpMd},{stroke:W.haloStrokeSm,blur:W.haloBlurSm,opacity:W.haloOpSm}],e,t,n,0),It.set(r,i)),i}function Gt(e,t,n){let r=`e|${e.toFixed(2)}|${t}|${n}|${Ut()}`,i=It.get(r);return i||(i=Ht([{stroke:W.extraStrokeOuter,blur:W.extraBlurOuter,opacity:W.extraOpOuter},{stroke:W.extraStrokeCore,blur:W.extraBlurCore,opacity:1}],e,t,n,W.extraFadeR),It.set(r,i)),i}function Kt(e,t,n,r,i){let a=t<<16|n<<8|r;if(i.canvas&&i.tint===a&&i.src===e)return i.canvas;let o=i.canvas,s=i.img;o&&s&&i.src===e||(o=document.createElement(`canvas`),o.width=e.canvas.width,o.height=e.canvas.height,s=o.getContext(`2d`)?.createImageData(o.width,o.height)??null);let c=o.getContext(`2d`);if(c&&s){let i=s.data,a=e.alpha;for(let e=0,o=0;e<a.length;e++,o+=4)i[o]=t,i[o+1]=n,i[o+2]=r,i[o+3]=a[e];c.putImageData(s,0,0)}return i.canvas=o,i.img=s,i.tint=a,i.src=e,o}function qt(e,t,n){let r=Math.max(0,Math.min(n,Math.min(e,t)/2));return 2*Math.max(0,e-2*r)+2*Math.max(0,t-2*r)+2*Math.PI*r}function Jt(e,t,n,r){return r===`circle`?2*Math.PI*Math.max(0,Math.min(n,Math.min(e,t)/2)):qt(e,t,n)}function Yt(e,t,n,r,i,a,o,s){let c=s||{x:0,y:0},l=Math.max(0,Math.min(r,Math.min(t,n)/2));if(o===`circle`){let r=2*Math.PI*l;if(r<=1e-4)return c.x=t*.5,c.y=n*.5,c;e=(e%r+r)%r;let o=-Math.PI/2+e/r*Math.PI*2,s=Math.max(0,l-i+a);return c.x=t*.5+s*Math.cos(o),c.y=n*.5+s*Math.sin(o),c}let u=Math.max(0,t-2*l),d=Math.max(0,n-2*l),f=Math.PI*l/2,p=2*(u+d)+4*f;e=(e%p+p)%p;let m=Math.max(0,l-i+a),h=e;if(h<u)return c.x=l+h,c.y=i-a,c;if(h-=u,h<f){let e=-Math.PI/2+(f>0?h/f:0)*(Math.PI/2);return c.x=t-l+m*Math.cos(e),c.y=l+m*Math.sin(e),c}if(h-=f,h<d)return c.x=t-i+a,c.y=l+h,c;if(h-=d,h<f){let e=(f>0?h/f:0)*(Math.PI/2);return c.x=t-l+m*Math.cos(e),c.y=n-l+m*Math.sin(e),c}if(h-=f,h<u)return c.x=t-l-h,c.y=n-i+a,c;if(h-=u,h<f){let e=Math.PI/2+(f>0?h/f:0)*(Math.PI/2);return c.x=l+m*Math.cos(e),c.y=n-l+m*Math.sin(e),c}if(h-=f,h<d)return c.x=i-a,c.y=n-l-h,c;h-=d;let g=Math.PI+(f>0?h/f:0)*(Math.PI/2);return c.x=l+m*Math.cos(g),c.y=l+m*Math.sin(g),c}function Xt(e,t,n,r,i,a){let o=Math.max(0,Math.min(i,Math.min(n,r)/2));if(a===`circle`){let i=2*Math.PI*o;return i<=1e-4?0:((Math.atan2(t-r/2,e-n/2)+Math.PI/2)/(2*Math.PI)*i%i+i)%i}let s=Math.max(0,n-2*o),c=Math.max(0,r-2*o),l=Math.PI*o/2,u=Math.PI/2,d=s,f=d+l,p=f+c,m=p+l,h=m+s,g=h+l,_=g+c,v=e>=o&&e<=n-o,y=t>=o&&t<=r-o;if(v&&y){let i=e,a=n-e,s=t,c=r-t,l=Math.min(i,a,s,c);return l===s?e-o:l===a?f+(t-o):l===c?m+(n-o-e):g+(r-o-t)}return v?t<r/2?e-o:m+(n-o-e):y?e>n/2?f+(t-o):g+(r-o-t):e>n/2&&t<r/2?d+(Math.atan2(t-o,e-(n-o))+u)/u*l:e>n/2?p+Math.atan2(t-(r-o),e-(n-o))/u*l:t>r/2?h+(Math.atan2(t-(r-o),e-o)-u)/u*l:_+(Math.atan2(t-o,e-o)+Math.PI)/u*l}var Zt={x:0,y:0},Qt={x:0,y:0};function $t(e,t,n,r,i,a){return Yt(e-.1,t,n,r,i,0,a,Zt),Yt(e+.1,t,n,r,i,0,a,Qt),Math.atan2(Qt.y-Zt.y,Qt.x-Zt.x)}function en(e,t,n){if(e===t)return n<e?0:1;let r=Math.max(0,Math.min(1,(n-e)/(t-e)));return r*r*(3-2*r)}function tn(e){if(e.samplePoints&&e.samplePoints.length>0)return e.samplePoints.map((e,t)=>({x:e.x,y:e.y,arc:t}));let t=Jt(e.width,e.height,e.cornerRadius,e.kind),n=W.inset*(e.scale??1),r=[];for(let i=0;i<p;i++){let a=i/p*t,o=Yt(a,e.width,e.height,e.cornerRadius,n,0,e.kind);r.push({x:o.x,y:o.y,arc:a})}return r}var nn=.05,rn=1e3/15*120,an=1e3/15,on=2e3,sn=400,cn=2.625,ln=1.008,un=.31,dn=140,fn=40,pn=20,mn=34,hn=.25,gn=.01,_n=.004,vn=.5,yn=3.5,q={x:0,y:0};function bn(e,t){let{width:n,height:r}=t,i=t.scale??1,a=Math.min(3,typeof window<`u`&&window.devicePixelRatio||1),o=Jt(n,r,t.cornerRadius,t.kind)/qt(dn,fn,pn),s=Math.max(1,W.haloHalfLen*o),c=Math.max(.6,W.extraHalfLen*o),l=Wt(s,i,a),u=Gt(c,i,a),d=Math.ceil(Math.max(l.ay,u.ay)+W.extraOutward*o*i+2),f=document.createElement(`div`);f.className=`metal-fx-glow-svg`,f.setAttribute(`aria-hidden`,`true`);let p=document.createElement(`div`);p.className=`metal-fx-glow-env`,p.style.cssText=`position:absolute;inset:0;pointer-events:none;opacity:0`;let m=document.createElement(`canvas`);m.className=`metal-fx-glow-canvas`;let h=n+2*d,g=r+2*d;m.width=Math.ceil(h*a),m.height=Math.ceil(g*a),m.style.cssText=`position:absolute;left:${-d}px;top:${-d}px;width:${h}px;height:${g}px;pointer-events:none`,p.appendChild(m),f.appendChild(p),e.appendChild(f);let _=m.getContext(`2d`,{willReadFrequently:!!t.maskDataUrl});if(!_)throw Error(`metal-fx: glow canvas 2D context unavailable`);let v={wrap:f,env:p,canvas:m,ctx:_,surroundPath:null,bandPath:null,maskAlpha:null,maskReady:!1,margin:d,dpr:a,halo:l,extra:u,haloTint:{canvas:null,img:null,tint:-1,src:null},extraTint:{canvas:null,img:null,tint:-1,src:null},mO:ae(),mI:ae(),maskSum:NaN,maskDeformed:!1,deform:null,width:n,height:r,cornerRadius:t.cornerRadius,kind:t.kind,scale:i,perim:tn(t),pointMode:!!(t.samplePoints&&t.samplePoints.length>0),currentIdx:0,appearedAt:0,glowOpacity:0,relocTween:null,relocNextIdx:-1,relocMul:0,envClock:0,cursorMode:!1,cursorArc:0,cursorTargetArc:0,lastTickMs:0,wanderS:0,wanderTargetS:0,wanderFrames:0,tintFrom:{r:255,g:255,b:255},tintTarget:{r:255,g:255,b:255},tintTween:null,tintHoldUntil:0,dX:NaN,dY:NaN,dAng:NaN,dEX:NaN,dEY:NaN,dHOp:NaN,dEOp:NaN,dHaloTint:``,dExtraTint:``,dirty:!0,dEnv:-1};if(t.maskDataUrl){let e=new Image;e.onload=()=>{let t=document.createElement(`canvas`);t.width=m.width,t.height=m.height;let i=t.getContext(`2d`,{willReadFrequently:!0});if(!i)return;i.scale(a,a),i.drawImage(e,d,d,n,r);let o=i.getImageData(0,0,t.width,t.height).data,s=t.width*t.height,c=new Float32Array(s);for(let e=0,t=3;e<s;e++,t+=4)c[e]=o[t]/255;let l=Bt(Float32Array.from(c),t.width,t.height,yn*a),u=0;for(let e=0;e<s;e++)l[e]>u&&(u=l[e]);let f=u>0?vn/u:0,p=new Uint8ClampedArray(s);for(let e=0;e<s;e++)p[e]=Math.round(Math.max(c[e],l[e]*f)*255);v.maskAlpha=p,v.maskReady=!0,v.dirty=!0},e.src=t.maskDataUrl}else xn(v,null);return v}function xn(e,t){if(e.pointMode)return;let{margin:n,width:r,height:i,cornerRadius:a}=e,o=e.kind===`circle`?2:1;oe(0,0,r,i,a,t,e.mO),oe(o,o,r-2*o,i-2*o,Math.max(0,a-o),t,e.mI);let s=new Path2D;Sn(s,e.mO,n);let c=new Path2D;Sn(c,e.mO,n),Sn(c,e.mI,n);let l=new Path2D;l.rect(0,0,r+2*n,i+2*n),l.addPath(s),e.surroundPath=l,e.bandPath=c,e.maskReady=!0}function Sn(e,t,n){let r=t.xy;for(let i=0;i<t.n;i++){let t=r[i*2]+n,a=r[i*2+1]+n;i===0?e.moveTo(t,a):e.lineTo(t,a)}e.closePath()}function Cn(e,t){if(!e)return 0;oe(0,0,t.width,t.height,t.cornerRadius,e,t.mO);let n=0,r=t.mO.xy;for(let e=0;e<t.mO.n;e+=4)n+=r[e*2]*1.37+r[e*2+1];return n}function wn(e,t){if(e.deform=t,!e.pointMode){if(t){let n=Cn(t,e);n!==e.maskSum&&(e.maskSum=n,xn(e,t),e.maskDeformed=!0,e.dirty=!0)}else e.maskDeformed&&(e.maskSum=NaN,xn(e,null),e.maskDeformed=!1,e.dirty=!0)}}function Tn(e,t,n,r,i=`dark`){var a;let{width:o,height:l,cornerRadius:u,perim:d}=e;if(d.length===0)return!1;let f=-1,p=e.currentIdx,m=0;for(let n=0;n<d.length;n++){let r=d[n],i=U(t,r.x,r.y,2);i>f&&(f=i,p=n),n===e.currentIdx&&(m=i)}let h=e.appearedAt>0&&n-e.appearedAt<W.minDwellMs,g=W.baseOp+(W.peakOp-W.baseOp)*en(W.lumLo,W.lumHi,m),_=!h&&f-m>nn,v=t.cursorLight,y=Le.enabled&&Le.catchLight&&!e.pointMode&&!!v&&v.w>.02,b=Jt(o,l,u,e.kind);y&&(e.cursorTargetArc=Xt(v.x,v.y,o,l,u,e.kind));let x=y?Math.min(1,W.peakOp*Le.catchGain*v.w):0,S=e.lastTickMs>0?Math.min(200,Math.max(.5,n-e.lastTickMs)):an;e.lastTickMs=n,e.envClock+=Math.min(S,mn);let C=e=>1-(1-e)**(S/an),w=Math.max(1,W.relocFadeMs),T=Math.max(1,W.relocFadeOutMs),E=()=>{e.appearedAt=n,e.wanderS=0,e.wanderTargetS=0,e.wanderFrames=0,e.relocTween=Me(0,1,w,je.smoothstep),Ne(e.relocTween,e.envClock)},D=t=>{e.relocNextIdx=t,e.relocTween=Me(1,0,T,je.smoothstep),Ne(e.relocTween,e.envClock)};if((a=e.relocTween)!=null&&a.done&&e.relocTween.to===0){let n=e.relocNextIdx;if(n===-2&&!y&&(n=-3),n===-3)e.cursorMode=!1,e.appearedAt=0,e.relocTween=null;else if(n===-2)e.cursorMode=!0,e.cursorArc=e.cursorTargetArc,e.glowOpacity=x,E();else{e.currentIdx=n;let r=d[e.currentIdx],i=U(t,r.x,r.y,2);e.glowOpacity=W.baseOp+(W.peakOp-W.baseOp)*en(W.lumLo,W.lumHi,i),E()}}if((!e.relocTween||e.relocTween.done)&&(e.appearedAt===0?(y?(e.cursorMode=!0,e.cursorArc=e.cursorTargetArc,e.glowOpacity=x):(e.cursorMode=!1,e.currentIdx=p,e.glowOpacity=g),E()):y===e.cursorMode?!e.cursorMode&&_&&D(p):D(y?-2:-3)),e.cursorMode){y&&(e.glowOpacity=x);let t=1-(1-Math.max(.01,Math.min(1,Le.catchFollow)))**(S/(1e3/60)),n=e.cursorTargetArc-e.cursorArc;n=(n%b+b*1.5)%b-b/2,e.cursorArc+=n*t}else e.glowOpacity+=(g-e.glowOpacity)*C(W.fadeRate);e.glowOpacity=Math.max(0,Math.min(1,e.glowOpacity)),e.relocMul=e.relocTween?Pe(e.relocTween,e.envClock):1;let O=Jt(o,l,u,e.kind)/qt(dn,fn,pn),k=W.wanderRange*O;e.wanderFrames+=S,e.wanderFrames>=rn&&(e.wanderTargetS=(Math.random()*2-1)*k,e.wanderFrames=0),e.wanderS+=(e.wanderTargetS-e.wanderS)*C(W.wanderLerp);let A,j,M,N,P;if(e.pointMode){let t=d[e.currentIdx];A=t.x+e.wanderS,j=t.y,M=0,N=A,P=j}else{let t=e.cursorMode?e.cursorArc:d[e.currentIdx].arc+e.wanderS,n=W.inset*e.scale;Yt(t,o,l,u,n,0,e.kind,q),A=q.x,j=q.y,M=$t(t,o,l,u,n,e.kind),Yt(t,o,l,u,n,W.extraOutward*O*e.scale,e.kind,q),N=q.x,P=q.y}e.deform&&(e.deform(A,j,q),A=q.x,j=q.y,e.deform(N,P,q),N=q.x,P=q.y);let F=i===`light`,I=F?te(t,A,j,2):ee(t,A,j,2);e.tintTween?e.tintTween.done&&(F?(e.tintFrom={r:e.tintFrom.r+(e.tintTarget.r-e.tintFrom.r)*e.tintTween.val,g:e.tintFrom.g+(e.tintTarget.g-e.tintFrom.g)*e.tintTween.val,b:e.tintFrom.b+(e.tintTarget.b-e.tintFrom.b)*e.tintTween.val},e.tintTarget={...I},e.tintTween=Me(0,1,sn),Ne(e.tintTween,n)):n>=e.tintHoldUntil&&(e.tintFrom={...e.tintTarget},e.tintTarget={...I},e.tintTween=Me(0,1,sn),Ne(e.tintTween,n),e.tintHoldUntil=n+on)):(e.tintFrom={...I},e.tintTarget={...I},e.tintTween=Me(0,1,sn),Ne(e.tintTween,n),e.tintHoldUntil=F?0:n+on),Pe(e.tintTween,n);let L=e.tintTween.val,R,z,B;if(F)R=Math.round(e.tintFrom.r+(e.tintTarget.r-e.tintFrom.r)*L),z=Math.round(e.tintFrom.g+(e.tintTarget.g-e.tintFrom.g)*L),B=Math.round(e.tintFrom.b+(e.tintTarget.b-e.tintFrom.b)*L);else{let t=e.tintFrom.r+(e.tintTarget.r-e.tintFrom.r)*L,n=e.tintFrom.g+(e.tintTarget.g-e.tintFrom.g)*L,r=e.tintFrom.b+(e.tintTarget.b-e.tintFrom.b)*L,i=Math.max(t,n,r)||1;R=Math.round(t/i*255),z=Math.round(n/i*255),B=Math.round(r/i*255)}let V=`rgb(${R},${z},${B})`,H=`#ffffff`;if(F){let e=s(R,z,B),[t,n,r]=c(e[0],Math.min(1,e[1]*cn),Math.max(un,e[2]*ln));H=`rgb(${t},${n},${r})`}let ne=Math.max(0,Math.min(1,r))*(e.pointMode?W.pointGain:1),re=Math.min(1,e.glowOpacity*W.haloOpMul*ne),ie=Math.min(1,e.glowOpacity*W.extraIntensity*ne);if(Math.abs(e.relocMul-e.dEnv)>.002){let t=e.relocMul>=.998&&e.dEnv<.998;e.dEnv=e.relocMul,e.env.style.opacity=e.relocMul.toFixed(3),t&&(e.dirty=!0)}let ae=!(!e.relocTween||e.relocTween.done)||e.cursorMode,oe=!(Math.abs(A-e.dX)<hn&&Math.abs(j-e.dY)<hn&&Math.abs(M-e.dAng)<gn&&Math.abs(N-e.dEX)<hn&&Math.abs(P-e.dEY)<hn),se=!(Math.abs(re-e.dHOp)<_n&&Math.abs(ie-e.dEOp)<_n),ce=V!==e.dHaloTint||H!==e.dExtraTint;return(e.dirty||oe||se||ce)&&(e.dX=A,e.dY=j,e.dAng=M,e.dEX=N,e.dEY=P,e.dHOp=re,e.dEOp=ie,e.dHaloTint=V,e.dExtraTint=H,e.dirty=!1,En(e,A,j,M,N,P,re,ie,V,H)),ae}function En(e,t,n,r,i,a,o,s,c,l){let{ctx:u,canvas:d,dpr:f,margin:p}=e;if(u.setTransform(1,0,0,1,0,0),u.globalCompositeOperation=`source-over`,u.globalAlpha=1,u.clearRect(0,0,d.width,d.height),o<=.002&&s<=.002||!e.maskReady)return;let m=o>.002?Kt(e.halo,...On(c),e.haloTint):null,h=s>.002?l===`#ffffff`?e.extra.canvas:Kt(e.extra,...On(l),e.extraTint):null,g=c=>{m&&(u.save(),u.translate(t+p,n+p),u.rotate(r),u.globalAlpha=o*c,u.drawImage(m,-e.halo.ax,-e.halo.ay,e.halo.w,e.halo.h),u.restore()),h&&(u.save(),u.translate(i+p,a+p),u.rotate(r),u.globalAlpha=s*c,u.drawImage(h,-e.extra.ax,-e.extra.ay,e.extra.w,e.extra.h),u.restore())};if(!e.pointMode&&e.surroundPath&&e.bandPath){u.save(),u.scale(f,f),u.clip(e.surroundPath,`evenodd`),g(.5),u.restore(),u.save(),u.scale(f,f),u.clip(e.bandPath,`evenodd`),g(1),u.restore();return}u.save(),u.scale(f,f),g(1),u.restore();let _=e.maskAlpha;if(!_)return;let v=u.getImageData(0,0,d.width,d.height),y=v.data;for(let e=0,t=3;e<_.length;e++,t+=4){let n=_[e];if(n!==255){if(n===0){y[t]=0;continue}y[t]=(y[t]*n+127)/255}}u.putImageData(v,0,0)}var Dn=[255,255,255];function On(e){if(e[0]===`#`)return Dn[0]=parseInt(e.slice(1,3),16),Dn[1]=parseInt(e.slice(3,5),16),Dn[2]=parseInt(e.slice(5,7),16),Dn;let t=4,n=0,r=0;for(;t<e.length&&r<3;){let i=e.charCodeAt(t++);i>=48&&i<=57?n=n*10+(i-48):(i===44||i===41)&&(Dn[r++]=n,n=0)}return Dn}function kn(e,t){e.pointMode===t.pointMode&&(t.currentIdx=Math.min(e.currentIdx,Math.max(0,t.perim.length-1)),t.appearedAt=e.appearedAt,t.glowOpacity=e.glowOpacity,t.relocTween=e.relocTween,t.relocNextIdx=e.relocNextIdx,t.relocMul=e.relocMul,t.envClock=e.envClock,t.cursorMode=e.cursorMode,t.cursorArc=e.cursorArc,t.cursorTargetArc=e.cursorTargetArc,t.lastTickMs=e.lastTickMs,t.wanderS=e.wanderS,t.wanderTargetS=e.wanderTargetS,t.wanderFrames=e.wanderFrames,t.tintFrom=e.tintFrom,t.tintTarget=e.tintTarget,t.tintTween=e.tintTween,t.tintHoldUntil=e.tintHoldUntil,t.dEnv=e.relocMul,t.env.style.opacity=e.relocMul.toFixed(3))}var An=Object.freeze({offsetY:1,blur:.5,alpha:.9,color:`#ffffff`});function jn(e,t,n){let r=Math.min(3,typeof window<`u`&&window.devicePixelRatio||1),i=Math.ceil(3*n.blur+Math.abs(n.offsetY)+1),a=t.width+2*i,o=t.height+2*i,s=document.createElement(`canvas`);s.className=`metal-fx-rim-canvas`,s.setAttribute(`aria-hidden`,`true`),s.width=Math.ceil(a*r),s.height=Math.ceil(o*r),s.style.cssText=`position:absolute;left:${-i}px;top:${-i}px;width:${a}px;height:${o}px;pointer-events:none`;let c=s.getContext(`2d`),l=document.createElement(`canvas`);l.width=s.width,l.height=s.height;let u=l.getContext(`2d`,{willReadFrequently:!0});if(!c||!u)return null;e.appendChild(s);let d={canvas:s,ctx:c,scratch:l,sctx:u,width:t.width,height:t.height,cornerRadius:t.cornerRadius,kind:t.kind,ring:t.ring,margin:i,dpr:r,opts:n,mO:ae(),mI:ae(),sum:NaN};return Nn(d,null,!0),d}function Mn(e,t,n){let r=t.xy;for(let i=0;i<t.n;i++){let t=r[i*2]+n,a=r[i*2+1]+n;i===0?e.moveTo(t,a):e.lineTo(t,a)}e.closePath()}function Nn(e,t,n=!1){let{width:r,height:i,cornerRadius:a,ring:o,margin:s,dpr:c}=e;oe(0,0,r,i,a,t,e.mO),oe(o,o,r-2*o,i-2*o,Math.max(0,a-o),t,e.mI);let l=0,u=e.mO.xy;for(let t=0;t<e.mO.n;t+=4)l+=u[t*2]*1.37+u[t*2+1];if(!n&&l===e.sum)return;e.sum=l;let{sctx:d,scratch:f,ctx:p,canvas:m,opts:h}=e,g=f.width,_=f.height;d.setTransform(1,0,0,1,0,0),d.clearRect(0,0,g,_),d.scale(c,c),d.fillStyle=`#fff`,d.beginPath(),Mn(d,e.mO,s),Mn(d,e.mI,s),d.fill(`evenodd`);let v=d.getImageData(0,0,g,_).data,y=g*_,b=new Float32Array(y);for(let e=0,t=3;e<y;e++,t+=4)b[e]=v[t]/255;let x=Math.round(h.offsetY*c)*g,S=new Float32Array(y);if(x>=0)for(let e=0;e<y;e++)S[e]=Math.max(0,b[e]-(e>=x?b[e-x]:0));else for(let e=0;e<y;e++)S[e]=Math.max(0,b[e]-(e-x<y?b[e-x]:0));let C=Bt(S,g,_,h.blur*c),w=parseInt(h.color.slice(1,3),16),T=parseInt(h.color.slice(3,5),16),E=parseInt(h.color.slice(5,7),16),D=p.createImageData(g,_),O=D.data;for(let e=0,t=0;e<y;e++,t+=4)O[t]=w,O[t+1]=T,O[t+2]=E,O[t+3]=Math.round(Math.min(1,C[e]*b[e]*h.alpha)*255);p.setTransform(1,0,0,1,0,0),p.putImageData(D,0,0)}function Pn(e){e&&e.canvas.remove()}var Fn=12,In=32,Ln=1,Rn=.55,zn=1,Bn=.85,Vn=0,Hn=1.3,Un=3.6,Wn=.7,Gn=1,Kn=.52,qn=1,Jn=.044,Yn=235,Xn=2.535,Zn=.7,Qn=.5,$n=new Set([`INPUT`,`TEXTAREA`,`SELECT`,`OPTION`]);function er(e,t){let n=Math.max(e.left-t.right,t.left-e.right,0),r=Math.max(e.top-t.bottom,t.top-e.bottom,0);return Math.sqrt(n*n+r*r)}function tr(e,t,n,r){return!(Math.min(e.bottom,t.bottom)-Math.max(e.top,t.top)<n||Math.max(e.left-t.right,t.left-e.right,0)>r)}function nr(e,t,n,r){return Math.min(e.right,t.right)-Math.max(e.left,t.left)<n?!1:Math.max(e.top-t.bottom,t.top-e.bottom,0)<=r}function rr(e,t,n,r,i,a){let o=Math.max(0,Math.min(a,r*.5,i*.5)),s=e.roundRect;typeof s==`function`?s.call(e,t,n,r,i,o):(e.moveTo(t+o,n),e.lineTo(t+r-o,n),e.quadraticCurveTo(t+r,n,t+r,n+o),e.lineTo(t+r,n+i-o),e.quadraticCurveTo(t+r,n+i,t+r-o,n+i),e.lineTo(t+o,n+i),e.quadraticCurveTo(t,n+i,t,n+i-o),e.lineTo(t,n+o),e.quadraticCurveTo(t,n,t+o,n))}function ir(e,t,n,r,i){!i.flipX&&!i.flipY?e.drawImage(t,i.sx??0,i.sy??0,n,r,i.x,i.y,i.w,i.h):(e.save(),i.flipX&&(e.translate(i.x+i.w,0),e.scale(-1,1)),i.flipY&&(e.translate(0,i.y+i.h),e.scale(1,-1)),e.drawImage(t,i.sx??0,i.sy??0,n,r,i.flipX?0:i.x,i.flipY?0:i.y,i.w,i.h),e.restore())}function ar(e,t,n,r,i,a,o){r<=2*o||i<=2*o?(e.beginPath(),rr(e,t,n,r,i,a),e.clip()):(e.beginPath(),rr(e,t,n,r,i,a),rr(e,t+o,n+o,r-2*o,i-2*o,Math.max(0,a-o)),e.clip(`evenodd`))}function or(e,t,n,r,i,a,o,s,c,l,u,d){let f=d??Math.max(1,Math.round(24*u)),p=Math.max(0,o),m=!0;for(let o=0;o<3&&p>1e-4;o++){let o=Math.min(1,p);e.save(),ar(e,l.x,l.y,l.w,l.h,l.r,f),e.globalCompositeOperation=m?`source-over`:`lighter`,m=!1,e.globalAlpha=o,ir(e,t,n,r,c),e.globalAlpha=1,e.globalCompositeOperation=`destination-in`,e.fillStyle=s,e.fillRect(0,0,i,a),e.restore(),p-=o}}function sr(e,t,n,r,i,a,o){let s=o|0;s<1||r<=2*s||i<=2*s?(e.beginPath(),rr(e,t,n,r,i,a),e.clip()):(e.beginPath(),rr(e,t,n,r,i,a),rr(e,t+s,n+s,r-2*s,i-2*s,Math.max(0,a-s)),e.clip(`evenodd`))}function cr(e,t,n,r,i,a,o,s,c,l,u,d){let f=s*u,p=!0;for(let s=0;s<3&&f>1e-4;s++){let s=Math.min(1,f);e.save(),sr(e,o.x,o.y,o.w,o.h,o.r,c),e.globalCompositeOperation=p?`source-over`:`lighter`,p=!1,e.globalAlpha=s,ir(e,t,n,r,d),e.globalAlpha=1,e.globalCompositeOperation=`destination-in`,e.fillStyle=l,e.fillRect(0,0,i,a),e.restore(),f-=s}}function lr(e,t,n,r,i,a,o,s){let c=e.createLinearGradient(r,i,a,o);c.addColorStop(0,`rgba(255,255,255,${s.toFixed(3)})`),c.addColorStop(.5,`rgba(255,255,255,${(s*.45).toFixed(3)})`),c.addColorStop(1,`rgba(255,255,255,0)`),e.save(),sr(e,t.x,t.y,t.w,t.h,t.r,n),e.globalCompositeOperation=`lighter`,e.lineWidth=n*2,e.strokeStyle=c,e.beginPath(),rr(e,t.x,t.y,t.w,t.h,t.r),e.stroke(),e.restore()}function ur(e){let t=getComputedStyle(e),n=[parseFloat(t.borderTopLeftRadius)||0,parseFloat(t.borderTopRightRadius)||0,parseFloat(t.borderBottomRightRadius)||0,parseFloat(t.borderBottomLeftRadius)||0].filter(e=>e>0);return n.length?Math.min.apply(null,n):0}function dr(e){let t=getComputedStyle(e),n=Math.max(parseFloat(t.borderTopWidth)||0,parseFloat(t.borderRightWidth)||0,parseFloat(t.borderBottomWidth)||0,parseFloat(t.borderLeftWidth)||0),r=0,i=0,a=t.boxShadow;if(a&&a!==`none`){let e=a.replace(/rgba?\([^)]*\)/g,e=>e.replace(/,/g,`\0`)).split(/,\s*/),t=1/0,n=1/0;for(let r of e){let e=r.match(/-?\d+(?:\.\d+)?px/g);if(!e||e.length<4)continue;let i=parseFloat(e[3]);i>0&&(/\binset\b/.test(r)?i<t&&(t=i):i<n&&(n=i))}Number.isFinite(t)&&(r=t),Number.isFinite(n)&&(i=n)}return{width:Math.max(n,r,i)||1,outerCssPx:Math.max(n,i)}}function fr(e){e.cornerRadius=ur(e.el);let t=dr(e.el);e.hairlineWidth=t.width,e.hairlineOuterCssPx=t.outerCssPx}function pr(e){typeof ResizeObserver<`u`&&(e.resizeObserver=new ResizeObserver(()=>fr(e)),e.resizeObserver.observe(e.el)),typeof MutationObserver<`u`&&(e.mutationObserver=new MutationObserver(()=>fr(e)),e.mutationObserver.observe(e.el,{attributes:!0,attributeFilter:[`style`,`class`]}))}function mr(e){var t,n;(t=e.resizeObserver)==null||t.disconnect(),e.resizeObserver=null,(n=e.mutationObserver)==null||n.disconnect(),e.mutationObserver=null}var hr=new Set,gr={...Object.freeze({enabled:!0,radius:11.5,strength:.57,penumbra:.55,falloff:.21,edgeFade:.7,softness:.24,repaintMs:36})},_r=null,vr=0,yr=0,br=!1;function xr(){vr!==0||typeof requestAnimationFrame>`u`||(vr=requestAnimationFrame(e=>{vr=0,e-yr<gr.repaintMs?xr():(yr=e,Ir())}))}var Sr=!1;function Cr(e,t){let n=gr.radius;for(let r of hr){let i=r.anchorEl.getBoundingClientRect(),a=r.el.getBoundingClientRect(),o=Math.min(i.left,a.left)-n,s=Math.max(i.right,a.right)+n,c=Math.min(i.top,a.top)-n,l=Math.max(i.bottom,a.bottom)+n;if(e>=o&&e<=s&&t>=c&&t<=l)return!0}return!1}function wr(e){if(_r={x:e.clientX,y:e.clientY},!gr.enabled)return;let t=Cr(e.clientX,e.clientY);(t||Sr)&&xr(),Sr=t}function Tr(){_r=null,Sr&&xr(),Sr=!1}function Er(e){typeof document>`u`||e===br||(br=e,e?(document.addEventListener(`pointermove`,wr,{passive:!0}),document.addEventListener(`pointerleave`,Tr),window.addEventListener(`blur`,Tr)):(document.removeEventListener(`pointermove`,wr),document.removeEventListener(`pointerleave`,Tr),window.removeEventListener(`blur`,Tr),_r=null))}function Dr(e,t,n,r,i,a,o,s,c){if(!_r)return;let l=gr;if(!l.enabled||l.strength<=0)return;let u=l.radius,d,f,p,m,h,g;if(i){let e=n.left>=r.right;d=e?r.right:n.right,f=e?n.left:r.left,p=_r.x,m=_r.y,h=Math.max(n.top,r.top),g=Math.min(n.bottom,r.bottom)}else{let e=n.top>=r.bottom;d=e?r.bottom:n.bottom,f=e?n.top:r.top,p=_r.y,m=_r.x,h=Math.max(n.left,r.left),g=Math.min(n.right,r.right)}let _=Math.min(d,f),v=Math.max(d,f),y=Math.max(1,v-_);if(p<_-u||p>v+u||m<h-u||m>g+u)return;let b=Math.max(0,Math.min(1,Math.abs(p-d)/y)),x=Math.max(.5,u*l.edgeFade),S=Math.min(1,Math.min(p-(_-u),v+u-p)/x),C=Math.min(1,Math.min(m-(h-u),g+u-m)/x),w=l.strength*(1-l.falloff*b)*S*C;if(w<=.001)return;let T=u*c*(1+l.penumbra*b),E=i?(m-r.top+s)*c:(m-r.left+s)*c,D=Math.max(0,Math.min(.5,(1-l.softness)*.5)),O=Math.max(.001,.5-D),k=i?o:a,A=Math.max(0,Math.floor(E-T)),j=Math.min(k,Math.ceil(E+T));if(j<=A)return;let M=new Float32Array(j-A);for(let e=A;e<j;e++){let t=(e+.5-(E-T))/(2*T),n=t<O?t/O:t>1-O?(1-t)/O:1;M[e-A]=1-w*Math.max(0,Math.min(1,n))}for(let n of[e,t]){let e=i?0:A,t=i?A:0,r=i?a:j-A,s=i?j-A:o,c=n.getImageData(e,t,r,s),l=c.data;if(i)for(let e=0;e<s;e++){let t=M[e];if(!(t>=.999))for(let n=e*r*4+3,i=(e+1)*r*4;n<i;n+=4)l[n]=l[n]*t}else for(let e=0;e<s;e++)for(let t=0;t<r;t++){let n=M[t];if(n>=.999)continue;let i=(e*r+t)*4+3;l[i]=l[i]*n}n.putImageData(c,e,t)}}var Or=null,kr=null,Ar=null,jr=null;function Mr(e,t){return Or||(Or=document.createElement(`canvas`),kr=document.createElement(`canvas`),Ar=Or.getContext(`2d`,{alpha:!0}),jr=kr.getContext(`2d`,{alpha:!0})),!Ar||!jr||!Or||!kr?!1:(Or.width!==e&&(Or.width=e,kr.width=e),Or.height!==t&&(Or.height=t,kr.height=t),Ar.setTransform(1,0,0,1,0,0),jr.setTransform(1,0,0,1,0,0),Ar.globalCompositeOperation=`source-over`,jr.globalCompositeOperation=`source-over`,Ar.clearRect(0,0,e,t),jr.clearRect(0,0,e,t),!0)}function Nr(e,t,n,r=1){if(typeof document>`u`||$n.has(e.tagName))return null;for(let t of hr)if(t.el===e)return t.strength=r,t;let i=document.createElement(`div`);i.setAttribute(`data-metal-fx-reflection`,``),i.setAttribute(`aria-hidden`,`true`);let a=document.createElement(`canvas`);a.className=`metal-fx-reflection-canvas`;let o=a.getContext(`2d`,{alpha:!0,willReadFrequently:!0});if(!o)return null;let s=document.createElement(`canvas`);s.className=`metal-fx-reflection-stroke-canvas`;let c=s.getContext(`2d`,{alpha:!0,willReadFrequently:!0});if(!c)return null;i.appendChild(a),i.appendChild(s);let l=getComputedStyle(e),u=!1;l.position===`static`&&(e.style.position=`relative`,u=!0);let d=!1;l.isolation!==`isolate`&&(e.style.isolation=`isolate`,d=!0),e.setAttribute(`data-metal-fx-reflect-host`,``),e.insertBefore(i,e.firstChild);let f=dr(e),p={el:e,anchor:t,anchorEl:n,strength:r,wrap:i,canvas:a,ctx:o,strokeCanvas:s,strokeCtx:c,cornerRadius:ur(e),hairlineWidth:f.width,hairlineOuterCssPx:f.outerCssPx,appliedPositionRelative:u,appliedIsolation:d,resizeObserver:null,mutationObserver:null};return pr(p),hr.add(p),Er(!0),p}function Pr(e){for(let t of hr)if(t.el===e){mr(t),t.canvas.width=0,t.canvas.height=0,t.strokeCanvas.width=0,t.strokeCanvas.height=0,t.wrap.parentNode===t.el&&t.el.removeChild(t.wrap),t.el.removeAttribute(`data-metal-fx-reflect-host`),t.appliedPositionRelative&&(t.el.style.position=``),t.appliedIsolation&&(t.el.style.isolation=``),hr.delete(t),hr.size===0&&Er(!1);return}}function Fr(e,t,n,r,i){if(r<1||i<1)return null;let a=e.getContext(`2d`);if(!a)return null;let o=a.getImageData(t,n,r,i).data,s=r,c=i,l=-1,u=-1;for(let e=0;e<i;e++){let t=e*r;for(let n=0;n<r;n++)o[(t+n)*4+3]>8&&(n<s&&(s=n),n>l&&(l=n),e<c&&(c=e),e>u&&(u=e))}return l<0?null:{x:t+s,y:n+c,w:l-s+1,h:u-c+1}}function Ir(){if(hr.size===0)return;let e=typeof window<`u`&&window.devicePixelRatio||1,t=new Map;for(let n of hr){let r=n.el.getBoundingClientRect(),i=t.get(n.anchorEl);if(i||(i=n.anchorEl.getBoundingClientRect(),t.set(n.anchorEl,i)),r.width<1||r.height<1||i.width<1||i.height<1)continue;let a=n.el.hasAttribute(`data-metal-fx-text`);if(a&&!n.glyphStyled&&(n.canvas.style.filter=`blur(0.4px) saturate(1.35) brightness(1.2)`,n.glyphStyled=!0),!tr(i,r,Ln,In)&&!nr(i,r,Ln,In)){n.canvas.width!==1&&(n.canvas.width=1,n.canvas.height=1),n.strokeCanvas.width!==1&&(n.strokeCanvas.width=1,n.strokeCanvas.height=1);continue}let o=a&&!!n.anchor.mask;o&&!n.anchor.wantRaw&&(n.anchor.wantRaw=!0),n.anchor.wantRing||(n.anchor.wantRing=!0);let s=!!n.anchor.deform&&!!n.anchor.ringCanvas,c=o&&n.anchor.rawCanvas?n.anchor.rawCanvas:s?n.anchor.ringCanvas:n.anchor.canvas,l=Math.round(n.anchor.overscan*e),u=l,d=l,f=(c.width|0)-2*l,p=(c.height|0)-2*l;if(n.anchor.mask&&!o){let e=Fr(c,u,d,f,p);e&&(u=e.x,d=e.y,f=e.w,p=e.h)}if(f<4||p<4)continue;let m=(i.left+i.right)*.5,h=(i.top+i.bottom)*.5,g=(r.left+r.right)*.5,_=(r.top+r.bottom)*.5,v=m-g,y=h-_,b=Math.max(i.left-r.right,r.left-i.right,0)>=Math.max(i.top-r.bottom,r.top-i.bottom,0),x=er(i,r),S=1-Math.min(1,x/Fn);S=S*S*(3-2*S);let C=Rn+.44999999999999996*S,w=Math.min(Un,C*Hn*Wn)*n.strength,T=i.left>=r.left&&i.right<=r.right&&i.top>=r.top&&i.bottom<=r.bottom?[!0,!1]:[b],E=n.anchor.scale??1,D=Math.max(Gn*E,n.hairlineWidth),O=Math.max(1,Math.round(D*e)),k=Math.max(1,Math.round(Math.max(qn*E,n.hairlineWidth)*e)),A=n.hairlineOuterCssPx;n.wrap.style.inset=`${-A}px`,n.wrap.style.borderRadius=`${Math.max(0,n.cornerRadius)}px`;let j=Math.max(1,Math.round((r.width+A*2)*e)),M=Math.max(1,Math.round((r.height+A*2)*e));n.canvas.width!==j&&(n.canvas.width=j),n.canvas.height!==M&&(n.canvas.height=M),n.strokeCanvas.width!==j&&(n.strokeCanvas.width=j),n.strokeCanvas.height!==M&&(n.strokeCanvas.height=M);let N=n.ctx;N.setTransform(1,0,0,1,0,0),N.clearRect(0,0,j,M);let P=n.strokeCtx;P.setTransform(1,0,0,1,0,0),P.clearRect(0,0,j,M);for(let[t,o]of T.entries()){let s=t>0&&Mr(j,M),l=s?Ar:N,m=s?jr:P,h=Math.min((a?Fn*1.5:Fn)*e,Math.max(j,M)),g,_,b,x;o?(g=v>0?j:0,b=v>0?j-h:h,_=M*.5,x=M*.5):(_=y>0?M:0,x=y>0?M-h:h,g=j*.5,b=j*.5);let S=N.createLinearGradient(g,_,b,x);S.addColorStop(0,`rgba(0,0,0,${zn})`),S.addColorStop(.5,`rgba(0,0,0,${Bn})`),S.addColorStop(1,`rgba(0,0,0,${Vn})`);let C=f/e,T=a?Math.max(1,Math.min(o?j:M,Math.round(o?f:p))):Math.max(1,Math.round(Yn*Math.max(.1,C/140)*e)),E,D,F,I,L=!1,R=!1;if(o){let t=Math.max(i.top,r.top),n=Math.min(i.bottom,r.bottom);L=!0,E=v>0?j-T:0,D=Math.round((t-r.top+A)*e),F=T,I=Math.max(1,Math.round((n-t)*e))}else{let t=Math.max(i.left,r.left),n=Math.min(i.right,r.right);R=!0,E=Math.round((t-r.left+A)*e),D=y>0?M-T:0,F=Math.max(1,Math.round((n-t)*e)),I=T}let z={x:E,y:D,w:F,h:I,flipX:L,flipY:R,sx:u,sy:d},B={x:0,y:0,w:j,h:M,r:Math.max(0,n.cornerRadius*e)},V=a?Math.min(1,w*Zn):Math.min(Un,w*Xn*Zn*Qn);or(l,c,f,p,j,M,V,S,z,B,e,a?Math.max(j,M):void 0),a||(cr(m,c,f,p,j,M,B,w,O,S,Kn,z),lr(m,B,k,g,_,b,x,Math.min(.85,Jn*w))),s&&(N.globalCompositeOperation=`lighter`,N.drawImage(Or,0,0),P.globalCompositeOperation=`lighter`,P.drawImage(kr,0,0))}for(let t of T)Dr(N,P,i,r,t,j,M,A,e);N.globalCompositeOperation=`source-over`,P.globalCompositeOperation=`source-over`}}var Lr=!1,Rr=0;function zr(){Lr||(Lr=!0,typeof requestAnimationFrame<`u`&&requestAnimationFrame(e=>{Lr=!1,!(e-Rr<u)&&(Rr=e,Ir())}))}var Br=`metal-fx-styles`,Vr=`
.metal-fx-root {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  isolation: isolate;
  overflow: visible;
  background: #272727;
  color: #f8f8f8;
}
.metal-fx-root[data-theme='light'] {
  background: #ffffff;
  color: #1d1d1d;
}

.metal-fx-root::before {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  pointer-events: none;
  z-index: 2;
  box-shadow: inset 0 0 50px 0 rgba(255, 255, 255, 0.02);
}
.metal-fx-root[data-theme='light']::before {
  box-shadow: inset 0 0 50px 0 rgba(0, 0, 0, 0.02);
}

.metal-fx-root::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  pointer-events: none;
  z-index: 4;
  box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.1);
}
.metal-fx-root[data-theme='light']::after {
  box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.06);
}
/* Circle variant gets a thicker outer rim than the button variant. */
.metal-fx-root[data-variant='circle']::after {
  box-shadow: inset 0 0 0 2px rgba(255, 255, 255, 0.1);
}
.metal-fx-root[data-theme='light'][data-variant='circle']::after {
  box-shadow: inset 0 0 0 2px rgba(0, 0, 0, 0.06);
}

.metal-fx-canvas {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  display: block;
  z-index: 0;
  pointer-events: none;
  border-radius: inherit;
}

/* The inner spacer — defines the inset geometry where the metal ring meets
   the interior (3 px for Button, 1-2 px for Circle) and carries the Circle dark
   hairline ('box-shadow: inset' rules below). Intentionally transparent so
   the wrapper's background propagates through to the punched shader centre,
   giving consumers a single surface tone to override. See "Single-surface
   background" in the file header for the rationale. */
.metal-fx-inner {
  position: absolute;
  inset: 3px;
  border-radius: inherit;
  z-index: 1;
  pointer-events: none;
}

.metal-fx-root[data-variant='button'][data-shape='pill'] .metal-fx-inner {
  border-radius: calc(var(--mfx-radius, 20px) - 3px);
}
.metal-fx-root[data-variant='button'][data-shape='circle'] .metal-fx-inner {
  border-radius: calc(var(--mfx-radius, 16px) - 3px);
}
.metal-fx-root[data-variant='circle'][data-shape='pill'] .metal-fx-inner {
  inset: 0;
  border-radius: var(--mfx-radius, 20px);
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.45);
}
.metal-fx-root[data-variant='circle'][data-shape='circle'] .metal-fx-inner {
  inset: 0;
  border-radius: var(--mfx-radius, 16px);
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.45);
}
/* Circle-variant hairline alpha — light mode.
   Source-of-truth: index.html L2261-2267. The 0.45-alpha black inset that
   reads as a single-pixel frame against the dark interior is too heavy
   on a #ffffff inner: it ends up looking like a hard 2-px black ring
   against the iridescent shader. Suppressed entirely (alpha 0) — the
   shader's own iridescent rim already defines the silhouette in light
   mode, so an extra dark hairline only competes with it. The rule is
   kept (rather than deleted) as a tunable hook in case a future variant
   wants to re-introduce a soft edge. NOTE: we keep the dark-mode inset
   and border-radius values because — unlike index.html — our renderer
   does NOT overscan the canvas in light mode, so there is no 1-px gap
   between inner element and shader to compensate for. */
.metal-fx-root[data-theme='light'][data-variant='circle'][data-shape='pill'] .metal-fx-inner,
.metal-fx-root[data-theme='light'][data-variant='circle'][data-shape='circle'] .metal-fx-inner {
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0);
}

/* ─── Combined glow SVG (z=3) ──────────────────────────────────────────────
   Single SVG per instance that holds BOTH the wide-halo group
   (#mfx_haloTravel) and the catch-light group (#mfx_extraTravel), exactly
   mirroring canonical's _buildGlowSvgInner (index.html L8078). One
   mix-blend-mode: screen lifts the combined composite onto the shader
   ring; per-frame opacity attributes on each inner group still drive the
   independent fade-in / fade-out cycles for the halo and the catch-light.

   Why a single SVG: the circle variant anchors halo + catch-light at the same
   perimeter point, so they overlap in the bright zone. Two separately-
   screened SVGs would double-screen the overlap (A + B + C - AB - AC -
   BC + ABC instead of A + B + C - AB - AC once both groups composite
   in source-over inside one SVG and then screen against the host once).
   That overlap looked muted versus canonical specifically on the circle
   variant where both layers travel together.

   Source-of-truth opacity: #btnGlowSvg drops to 0.7 in dark and 0.2746 in
   light (index.html L632/L643). */
.metal-fx-glow-svg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
  z-index: 3;
  pointer-events: none;
  opacity: 0.7;
}
.metal-fx-root[data-theme='light'] .metal-fx-glow-svg {
  /* Light-mode 1-px overscan mirrors .btn-glow-svg in metal.html so the
     halo stays glued to the visible silhouette (the shader ring there sits
     1 px outside the host's padding box). */
  inset: -1px;
  width: calc(100% + 2px);
  height: calc(100% + 2px);
  mix-blend-mode: multiply;
  /* Source-of-truth: html[data-theme="light"] #btnGlowSvg { opacity: 0.2746 }
     → −35 % from 0.4225 from the original 0.7 dark-mode opacity. */
  opacity: 0.2746;
  filter: saturate(5.355) brightness(0.78);
}
/* Circle light-mode small variants (e.g. 36×36 send button): the geometrically
   shrunk halo loses density when multiplied against #ffffff. Mirror the
   canonical override at index.html L2316 — bump saturation + drop brightness
   so the small glow holds together visually. */
.metal-fx-root[data-variant='circle'][data-shape='circle'][data-theme='light'] .metal-fx-glow-svg {
  filter: saturate(7.5) brightness(0.6);
}

/* The wrapped child — hoisted into z=5 so it sits above every overlay, with
   normalized chrome so consumer button styles don't fight the metal frame. */
.metal-fx-content {
  position: relative;
  z-index: 5;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 100%;
  pointer-events: none;
}
.metal-fx-content > * {
  pointer-events: auto;
}
.metal-fx-root[data-normalize='true'] .metal-fx-content > * {
  background: transparent !important;
  border: 0 !important;
  outline: 0 !important;
  box-shadow: none !important;
  /* Sizing: we deliberately DO NOT force \`width: 100%; height: 100%\` on the
     child here. That used to be the contract ("the wrapper is the visible
     button surface; the child stretches to fill it"), but it created a cyclic
     percentage dependency: the wrapper is \`inline-flex\` with no intrinsic
     size, .metal-fx-content is \`width/height: 100%\` of the wrapper, and the
     child was \`100%\` of .metal-fx-content. With nothing breaking the cycle,
     icon-only / class-sized children collapsed.

     The new contract: the child sizes itself (intrinsic content, CSS class,
     or inline style — all work), and the wrapper's \`inline-flex\` wraps it
     tightly. Consumers who want a metal frame BIGGER than the child (e.g.
     padding around an icon) size <MetalFx style={{ width, height }}> AND
     explicitly set width/height on the child to fill (or accept that the
     child renders at its intrinsic size, centered).

     Typography is intentionally NOT touched. We used to apply
     \`color: inherit; font: inherit;\` here to "match" the wrapper, but
     \`font: inherit\` is a shorthand that overrides font-family, font-size,
     font-weight, AND line-height on the child — which (a) shrank the
     button height (line-height changes propagate through the flex
     content box) and (b) scaled em-based icons / font-icons inside the
     child to whatever the wrapper inherited. The wrapper now stays out
     of the child's typography entirely; consumers who want typographic
     normalization can apply it themselves on the child element. */
}

[data-metal-fx-reflection] {
  position: absolute;
  inset: 0;
  pointer-events: none;
  border-radius: inherit;
  overflow: hidden;
  z-index: 0;
  isolation: isolate;
}
.metal-fx-reflection-canvas {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  display: block;
  filter: blur(4px) saturate(1.2) brightness(1.58);
}
.metal-fx-reflection-stroke-canvas {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  display: block;
  filter: saturate(1.35) brightness(1.75);
}
/* Hosts that participate as reflection targets need positioning + isolation
   so the wrap composites only against the host (not the parent stack). The
   wrap injects these inline as well, but stating them here keeps reflections
   working on hosts that already have other inline styles applied. */
[data-metal-fx-reflect-host] {
  isolation: isolate;
}
`,Hr=!1;function Ur(){if(Hr||typeof document>`u`)return;if(document.getElementById(Br)){Hr=!0;return}let e=document.createElement(`style`);e.id=Br,e.textContent=Vr,document.head.appendChild(e),Hr=!0}Ur();var Wr={position:`absolute`,inset:0,width:`100%`,height:`100%`},Gr={position:`absolute`,inset:3},Kr={position:`absolute`,inset:0,pointerEvents:`none`,zIndex:3,borderRadius:`inherit`},qr={position:`absolute`,inset:0,pointerEvents:`none`,zIndex:4},Jr=new Map;function Yr(){let e=globalThis;e.__MFX_DEBUG__&&(e.__mfxGlow=Jr)}_e((e,t)=>{let n=Jr.get(e);return n?Tn(n.handles,e,t,e.opacityMul*e.glowGain,n.themeRef.current):!1});function Xr(e){let[t,n]=(0,a.useState)(()=>e===`auto`?typeof window>`u`||!window.matchMedia||window.matchMedia(`(prefers-color-scheme: dark)`).matches?`dark`:`light`:e);return(0,a.useEffect)(()=>{if(e!==`auto`){n(e);return}if(typeof window>`u`||!window.matchMedia)return;let t=window.matchMedia(`(prefers-color-scheme: dark)`),r=()=>n(t.matches?`dark`:`light`);return r(),t.addEventListener(`change`,r),()=>t.removeEventListener(`change`,r)},[e]),t}var Zr=(0,a.forwardRef)(function({children:e,variant:t=`button`,preset:n=`chromatic`,theme:r=`auto`,strength:o=1,glowGain:s=1,paused:c=!1,borderRadius:l,normalizeHostStyles:u=!0,reflectionTargets:d,disableGlow:f=!1,innerShadow:p,shaderScale:m,ringCssPx:h,scale:g=1,mask:_,glowMode:v=`mask`,className:y,style:b,...x},S){let C=(0,a.useRef)(null),w=(0,a.useRef)(null),T=(0,a.useRef)(null),E=(0,a.useRef)(null),D=(0,a.useRef)(null),O=(0,a.useRef)(null),A=(0,a.useRef)(null),j=(0,a.useRef)(null),M=(0,a.useRef)(`dark`),N=(0,a.useRef)(0),[P,F]=(0,a.useState)(!1),I=Xr(r),L=(0,a.useMemo)(()=>k(),[]);M.current=I;let R=t===`circle`?`circle`:`pill`,z=!f;(0,a.useImperativeHandle)(S,()=>C.current,[]);let B=(e,t)=>{if(R===`circle`)return Math.min(e,t)/2;let n=typeof l==`number`?l:(()=>{let e=O.current?.firstElementChild;if(e){let t=parseFloat(getComputedStyle(e).borderTopLeftRadius);if(Number.isFinite(t)&&t>0)return t}return N.current})();return Math.min(n,Math.min(e,t)/2)};(0,a.useEffect)(()=>{L&&he(n,I)},[n,I,L]),(0,a.useEffect)(()=>{let e=A.current;e&&de(e,{mask:_??null})},[_]),(0,a.useEffect)(()=>{let e=A.current;e&&de(e,{paused:c})},[c]),(0,a.useEffect)(()=>{let e=A.current;if(!e)return;let t={};m!==void 0&&(t.shaderScale=m),h!==void 0&&(t.ringCssPx=h),g!==void 0&&(t.scale=g),Object.keys(t).length>0&&de(e,t)},[m,h,g]),(0,a.useLayoutEffect)(()=>{let e=w.current,t=C.current,n=T.current;if(!e||!t||!L)return;{let e=getComputedStyle(t),n=parseFloat(e.borderTopLeftRadius);N.current=Number.isFinite(n)?n:0}let r=()=>{let e=t.getBoundingClientRect(),n=Math.max(1,Math.round(e.width)),r=Math.max(1,Math.round(e.height));return{cssWidth:n,cssHeight:r,cornerRadius:B(n,r)}},i=r();A.current=se({onComposite:()=>{let e=A.current,t=j.current;e&&t&&wn(t,e.deform);let n=D.current;e&&n&&Nn(n,e.deform)},hostCanvas:e,cssWidth:i.cssWidth,cssHeight:i.cssHeight,cornerRadius:i.cornerRadius,kind:R,paused:c,shaderScale:m,ringCssPx:h,scale:g,mask:_??null,onFirstCopy:()=>F(!0)}),t.style.setProperty(`--mfx-radius`,`${i.cornerRadius}px`),t.style.borderRadius=`${i.cornerRadius}px`;let a=(e,t)=>{if(!_||v===`ring`)return{};let n=window.devicePixelRatio||1,r=document.createElement(`canvas`);r.width=Math.max(1,Math.round(e*n)),r.height=Math.max(1,Math.round(t*n));let i=r.getContext(`2d`);if(!i)return{};i.fillStyle=`#fff`,_(i,r.width,r.height,n);let a=i.getImageData(0,0,r.width,r.height).data,o=[],s=Math.max(1,Math.round(2*n));for(let e=s>>1;e<r.height;e+=s)for(let t=s>>1;t<r.width;t+=s)a[(e*r.width+t)*4+3]>128&&o.push({x:t/n,y:e/n});return{samplePoints:o,maskDataUrl:r.toDataURL(`image/png`)}};n&&(j.current=bn(n,{width:i.cssWidth,height:i.cssHeight,cornerRadius:i.cornerRadius,kind:R,scale:g,...a(i.cssWidth,i.cssHeight)}));let o=e=>{if(!n)return;let t=j.current;n.innerHTML=``,j.current=bn(n,{width:e.cssWidth,height:e.cssHeight,cornerRadius:e.cornerRadius,kind:R,scale:g,...a(e.cssWidth,e.cssHeight)}),t&&kn(t,j.current);let r=A.current;r&&j.current&&Jr.set(r,{handles:j.current,themeRef:M})},s=()=>p?p===!0?An:{...An,...p}:null,l=e=>{let t=E.current,n=A.current;Pn(D.current),D.current=null;let r=s();t&&n&&r&&(D.current=jn(t,{width:e.cssWidth,height:e.cssHeight,cornerRadius:e.cornerRadius,kind:R,ring:n.ringCssPx},r))};l(i);let u=0,d=i.cssWidth,f=i.cssHeight,y=i.cornerRadius,b=new ResizeObserver(()=>{u===0&&(u=requestAnimationFrame(()=>{u=0;let e=r(),n=A.current;!n||Math.abs(e.cssWidth-d)<.5&&Math.abs(e.cssHeight-f)<.5&&Math.abs(e.cornerRadius-y)<.5||(d=e.cssWidth,f=e.cssHeight,y=e.cornerRadius,de(n,{cssWidth:e.cssWidth,cssHeight:e.cssHeight,cornerRadius:e.cornerRadius}),t.style.setProperty(`--mfx-radius`,`${e.cornerRadius}px`),t.style.borderRadius=`${e.cornerRadius}px`,o(e),l(e))}))});b.observe(t);let x=null,S=()=>{let e=A.current;if(e&&pe(e)){let e=r();o(e),l(e)}O()},O=()=>{x?.removeEventListener(`change`,S),x=typeof window.matchMedia==`function`?window.matchMedia(`(resolution: ${window.devicePixelRatio||1}dppx)`):null,x?.addEventListener(`change`,S)};O();let k=Ie(e=>{e&&A.current&&o(r())}),P=null;return typeof IntersectionObserver<`u`&&(P=new IntersectionObserver(e=>{let t=A.current;if(t)for(let n of e)fe(t,n.isIntersecting)},{rootMargin:`64px`}),P.observe(t)),A.current&&j.current&&(Jr.set(A.current,{handles:j.current,themeRef:M}),le(A.current)),it(),Yr(),()=>{at(),Pn(D.current),D.current=null,b.disconnect(),x?.removeEventListener(`change`,S),P?.disconnect(),k(),u!==0&&cancelAnimationFrame(u);let e=A.current;e&&(Jr.delete(e),ue(e),ce(e)),A.current=null,j.current=null,n&&(n.innerHTML=``)}},[R]),(0,a.useEffect)(()=>{let e=A.current;e&&de(e,{opacityMul:Math.max(0,Math.min(1,o)),glowGain:Math.max(0,s)})},[o,s,t]),(0,a.useEffect)(()=>{let e=A.current,t=C.current;if(!e||!t||!d||I!==`dark`)return;e.onAfterFrame=zr;let n=d.flatMap(e=>{let t=`current`in e?e:e.ref,n=`current`in e?1:e.strength??1;return t.current?[{el:t.current,strength:n}]:[]});for(let{el:r,strength:i}of n)Nr(r,e,t,i);return()=>{e.onAfterFrame=void 0;for(let{el:e}of n)Pr(e)}},[d,I]),(0,a.useEffect)(()=>{let e=C.current,t=A.current;if(!e||!t)return;let n=B(t.cssWidth,t.cssHeight);de(t,{cornerRadius:n}),e.style.setProperty(`--mfx-radius`,`${n}px`),e.style.borderRadius=`${n}px`},[l,I,t,R]);let V=(0,a.useMemo)(()=>({...b,"--mfx-strength":String(Math.min(1,Math.max(0,o))),opacity:+!!P,visibility:P?`visible`:`hidden`,transition:P?`opacity 0.15s ease-out`:`none`}),[b,o,P]);return L?(0,i.jsxs)(`div`,{...x,ref:C,className:y?`metal-fx-root ${y}`:`metal-fx-root`,"data-variant":t,"data-shape":R,"data-theme":I,"data-paused":c?`true`:void 0,"data-normalize":u?`true`:`false`,style:V,children:[(0,i.jsx)(`canvas`,{ref:w,className:`metal-fx-canvas`,style:Wr}),(0,i.jsx)(`div`,{className:`metal-fx-inner`,"aria-hidden":`true`,style:Gr}),(0,i.jsx)(`div`,{ref:T,"aria-hidden":`true`,style:{...Kr,display:z?void 0:`none`}}),p?(0,i.jsx)(`div`,{ref:E,"aria-hidden":`true`,style:qr}):null,(0,i.jsx)(`div`,{ref:O,className:`metal-fx-content`,children:e})]}):(0,i.jsx)(`div`,{...x,ref:C,className:y?`metal-fx-fallback ${y}`:`metal-fx-fallback`,"data-metal-fx-unsupported":``,style:{display:`inline-flex`,...b},children:e})});Zr.displayName=`MetalFx`,Object.freeze({metalOpacity:.62,shaderScale:2.8,glowGain:2.5,innerShadow:{offsetY:1,blur:.5,alpha:.9}}),Object.freeze({metalOpacity:.8,shaderScale:1.6,core:Object.freeze({r:46,blur:100,a:.94,size:49}),gradient:0,glow:.41}),{...Object.freeze({enabled:!0,applyTo:`ring`,strength:.74,fadeInMs:200,fadeOutMs:350,smoothMs:140,reach:36,blob:13,liquidBlob:10,maxDisp:9,gain:.6,pressGain:.55,pullGain:.49,press:5,liquid:7.5,liquidReach:8,liquidStiffness:53,liquidDamping:9,stiffness:260,damping:13,mass:1,follow:.32,mapRes:2,smooth:.25})};var Qr={locale:`en`,duration:400,ease:`cubic-bezier(0.19, 1, 0.22, 1)`,disabled:!1,respectReducedMotion:!0};function $r(e,t,n){if(n<1){let r=t*Math.sqrt(1-n*n);return 1-Math.exp(-n*t*e)*(Math.cos(r*e)+n*t/r*Math.sin(r*e))}let r=Math.sqrt(n*n-1),i=-t*(n+r),a=-t*(n-r),o=-i/(a-i);return 1-(1-o)*Math.exp(i*e)-o*Math.exp(a*e)}function ei(e,t,n){let r=0;for(let i=0;i<10;i+=.001)if(Math.abs($r(i,e,t)-1)>n)r=0;else if(r+=.001,r>.1)return Math.ceil((i-r+.001)*1e3);return 1e4}function ti(e){return typeof CSS>`u`||typeof CSS.supports!=`function`||CSS.supports(`transition-timing-function`,e)}function ni(e,t){let{easing:n,duration:r}=typeof e==`object`?ii(e):{easing:e,duration:t};return{ease:ti(n)?n:Qr.ease,duration:r}}var ri=new Map;function ii(e){let{stiffness:t=100,damping:n=10,mass:r=1,precision:i=.001}=e??{},a=`${t}:${n}:${r}:${i}`,o=ri.get(a);if(o)return o;let s=Math.sqrt(t/r),c=n/(2*Math.sqrt(t*r)),l=ei(s,c,i),u=Math.min(100,Math.max(32,Math.round(l/15))),d=[];for(let e=0;e<u;e++){let t=e/(u-1)*(l/1e3),n=e===u-1?1:$r(t,s,c);d.push(Math.round(n*1e4)/1e4+``)}for(;d.length>2&&d[d.length-2]===`1`;)d.splice(d.length-2,1);let f={easing:`linear(${d.join(`, `)})`,duration:l};return ri.set(a,f),f}var ai=new Map;function oi(e,t){let n=`\0p${e.name}\0`;return r=>{if(r===void 0){let r=ai.get(e.name)??0;return ai.set(e.name,r+1),t.take(`${n}${r}`)}return t.take(`${n}${r.replaceAll(`\0`,``)}`)}}function si(e,t,n){return e.find(e=>e.segment&&e.claim?.(t,n))}function ci(e){let t=new Map;for(let n of e)for(let e of Object.keys(n.kinds??{}))t.set(e,n);return t}var li={linear:[0,0,1,1],ease:[.25,.1,.25,1],"ease-in":[.42,0,1,1],"ease-out":[0,0,.58,1],"ease-in-out":[.42,0,.58,1]},ui=(e,t,n)=>{let r=1-n;return 3*r*r*n*e+3*r*n*n*t+n*n*n};function di(e,t,n,r){return i=>{if(i<=0)return 0;if(i>=1)return 1;let a=0,o=1;for(let t=0;t<24;t+=1){let t=(a+o)/2;ui(e,n,t)<i?a=t:o=t}return ui(t,r,(a+o)/2)}}function fi(e){let t=[...e];(t[0]===null||t[0]===void 0)&&(t[0]=0),t[t.length-1]===null&&(t[t.length-1]=1);for(let e=1;e<t.length;e+=1){if(t[e]!==null)continue;let n=e;for(;t[n]===null;)n+=1;let r=t[e-1],i=(t[n]-r)/(n-e+1);for(let a=e;a<n;a+=1)t[a]=r+i*(a-e+1)}return t.map((e,t,n)=>t===0?e:Math.max(e,n[t-1]))}function pi(e){let t=[],n=[];for(let r of e.split(`,`)){let e=r.trim().split(/\s+/).filter(Boolean),i=Number(e[0]);if(!Number.isFinite(i))return null;let a=e.slice(1);if(a.length>2)return null;if(a.length===0)t.push(i),n.push(null);else for(let e of a){if(!e.endsWith(`%`))return null;let r=Number(e.slice(0,-1));if(!Number.isFinite(r))return null;t.push(i),n.push(r/100)}}if(t.length<2)return null;let r=fi(n);return e=>{if(e<=r[0])return t[0];let n=r.length-1;if(e>=r[n])return t[n];let i=0;for(;i<n&&r[i+1]<e;)i+=1;let a=r[i+1]-r[i];return a===0?t[i+1]:t[i]+(t[i+1]-t[i])*(e-r[i])/a}}function mi(e){let t=e.trim().toLowerCase(),n=li[t];if(n)return di(...n);let r=/^cubic-bezier\(([^)]*)\)$/.exec(t);if(r){let e=r[1].split(`,`).map(e=>Number(e.trim()));return e.length!==4||e.some(e=>!Number.isFinite(e))?null:di(e[0],e[1],e[2],e[3])}let i=/^linear\(([^)]*)\)$/.exec(t);return i?pi(i[1]):null}var hi=1e-4;function gi(e,t){let n=Math.min(Math.max(t,0),1-hi);return(e(n+hi)-e(n))/hi}function _i(e,t){return e*t}function vi(e,t=getComputedStyle(e)){return yi(t.transform)}function yi(e){if(!e||e===`none`)return{tx:0,ty:0};let t=e.match(/matrix\(([^)]+)\)/);if(!t)return{tx:0,ty:0};let n=t[1].split(`,`).map(Number);return{tx:n[4]||0,ty:n[5]||0}}function bi(e,t=getComputedStyle(e)){let n=parseFloat(t.width),r=parseFloat(t.height);if(Number.isNaN(n)||Number.isNaN(r)){let t=e.getBoundingClientRect();return{width:t.width,height:t.height}}return{width:n,height:r}}var xi=`backwards`;function Si(e){let t=getComputedStyle(e),{tx:n,ty:r}=yi(t.transform),i=parseFloat(t.opacity);return{tx:n,ty:r,opacity:Number.isFinite(i)?i:1}}var J=null,Ci=e=>e.some(e=>{let t=e.effect;return!!t?.composite&&t.composite!==`replace`});function wi(e){J=new Map;let t=new Map;for(let t of e.getAnimations({subtree:!0})){let e=t.effect?.target;if(!e)continue;let n=J.get(e);n?n.push(t):J.set(e,[t])}for(let[e,n]of J){if(Ci(n))continue;let r=getComputedStyle(e);t.set(e,{transform:r.transform,transformOrigin:r.transformOrigin,opacity:r.opacity})}return t}function Ti(e,t,n,r={},i){let a=e.get(t),o=r.composite&&r.composite!==`replace`,s=!Array.isArray(n)&&Object.values(n).some(Array.isArray);if(!a||o||s)return t.animate(n,r);let c=(Array.isArray(n)?n:[n]).map(e=>({...e})),l=new Set(c.flatMap(e=>Object.keys(e)));for(let e of[`offset`,`easing`,`composite`])l.delete(e);for(let e of ki(t))`animationName`in e||`transitionProperty`in e||e.effect?.getKeyframes().flatMap(e=>Object.keys(e))?.some(e=>l.has(e))&&e.cancel();let u=c[0];(c.length===1&&u.offset!==0||(u.offset??0)>0)&&c.unshift({offset:0});let d=c[0];if(c.some(e=>`transform`in e)){let e=i&&(i.x||i.y),t=a.transform===`none`?``:a.transform;d.transform=e?`translate(${i.x}px, ${i.y}px) ${t}`.trim():a.transform,d.transformOrigin=a.transformOrigin}return c.some(e=>`opacity`in e)&&(d.opacity=a.opacity),t.animate(c,r)}function Ei(e,t){if(!J)return;let n=J.get(e);n?n.push(t):J.set(e,[t])}function Di(){let e=J;return J=null,e}function Oi(e){J=e}function ki(e){return J?J.get(e)??[]:e.getAnimations()}function Ai(e){ki(e).forEach(e=>e.cancel())}function ji(e,t=Si(e)){return Ai(e),t}var Mi=8,Ni=.1,Pi=.5,Fi=.5,Ii=()=>performance.now();function Li(e,t){let n=Math.max(0,Math.min(Mi,t)-gi(e,0));if(!(n>0))return{curve:e,k:0};let r=Math.max(3,Math.ceil(n/(Math.E*Ni))-1);return{curve:t=>t>=1?1:e(t)+n*t*(1-t)**r,k:n}}function Ri(e,t){let n=Math.min(120,Math.max(32,Math.round(t/8))),r=[];for(let t=0;t<n;t+=1){let i=t/(n-1),a=t===n-1?1:e(i);r.push(`${Math.round(a*1e4)/1e4}`)}return`linear(${r.join(`, `)})`}function zi(e,t,n,r,i,a,o,s){let c=(n,r,i,o,s)=>{let c=e.animate([{[t]:`${n}px`},{[t]:`${r}px`}],{duration:a,easing:i,fill:`both`});return s!==void 0&&(c.currentTime=s),{anim:c,from:n,to:r,easing:i,curve:o,startedAt:Ii()-(s??0)}};if(i&&i.elapsed!==null&&Math.abs(i.to-r)<Fi)return c(i.from,i.to,i.easing,i.curve,i.elapsed);let l=r-n,u=o,d=s;if(s&&Math.abs(l)>Pi){let e=Li(s,(i?.velocity??0)*a/l);e.k>0&&(d=e.curve,u=Ri(e.curve,a))}return c(n,r,u,d)}function Bi(e,t){let n=e.anim.currentTime===null,r=Ii()-e.startedAt,i=n||!Number.isFinite(r)||r>=t||r<0?null:r;return{from:e.from,to:e.to,easing:e.easing,curve:e.curve,elapsed:i,velocity:i===null||!e.curve?0:(e.to-e.from)*gi(e.curve,i/t)/t}}var Y=new WeakMap;function Vi(e){return Y.get(e)?.snapshot()}function Hi(e){e.style.width=``,e.style.height=``,e.style.transitionProperty=``}function Ui(e){let t=Y.get(e);t&&(Y.delete(e),t.stop())}function Wi(e){return Y.has(e)}function Gi(e){let t=Y.get(e);t&&(Y.delete(e),t.stop()),Hi(e)}function Ki(e,t,n,r,i){let a=qi(e,t,n);a&&Ji(e,a,bi(e),r,i)}function qi(e,t,n){let r=Vi(e);return Ui(e),t===0||n===0?(Hi(e),null):(e.style.transitionProperty=`none`,e.style.width=``,e.style.height=``,{oldWidth:t,oldHeight:n,previous:r})}function Ji(e,{oldWidth:t,oldHeight:n,previous:r},{width:i,height:a},o,s){let c=mi(s),l=zi(e,`width`,t,i,r?.width,o,s,c),u=zi(e,`height`,n,a,r?.height,o,s,c),d=()=>{l.anim.cancel(),u.anim.cancel()};l.anim.onfinish=()=>{Y.delete(e),d(),Hi(e)},Y.set(e,{stop:d,snapshot:()=>({width:Bi(l,o),height:Bi(u,o)})})}function Yi(e,t,n,r){Ui(e),e.style.transitionProperty=`none`,e.style.width=`${t}px`,e.style.height=`${n}px`;let i=setTimeout(()=>{Y.delete(e),Hi(e)},r),a=e=>({from:e,to:e,easing:`linear`,curve:null,elapsed:null,velocity:0});Y.set(e,{stop:()=>clearTimeout(i),snapshot:()=>({width:a(t),height:a(n)})})}function Xi(e,t){let{dx:n,dy:r,duration:i,ease:a}=t,o=e.animate({transform:`translate(${n}px, ${r}px)`,offset:1},{duration:i,easing:a,fill:`both`}),s=e.animate({opacity:0,offset:1},{duration:_i(i,.25),easing:`linear`,fill:`both`});return s.onfinish=()=>e.remove(),[o,s]}function Zi(e,t){let{deltaX:n,deltaY:r,isNew:i,duration:a,ease:o}=t,s=ji(e,t.previous),c=n+s.tx,l=r+s.ty,u=i&&s.opacity>=1?0:s.opacity;if(!i&&c===0&&l===0&&u===1)return[];let d=[e.animate([{transform:`translate(${c}px, ${l}px)`},{transform:`none`}],{duration:a,easing:o,fill:xi})];return u<1&&d.push(e.animate([{opacity:u},{opacity:1}],{duration:_i(a,i?.5:.25),delay:i?_i(a,.25):0,easing:`linear`,fill:xi})),d}var Qi={name:`fade`,animate:{text:{enter:(e,{delta:t,from:n,duration:r,ease:i})=>Zi(e,{deltaX:t.x,deltaY:t.y,isNew:!0,previous:n,duration:r,ease:i}),exit:(e,{delta:t,duration:n,ease:r})=>Xi(e,{dx:t.x,dy:t.y,duration:n,ease:r})}}},$i=6,ea=.8,ta=.45,na=.35;function ra(e){let t=Math.min(...e.map(e=>e.left)),n=Math.max(...e.map(e=>e.right)),r=Math.min(...e.map(e=>e.top)),i=Math.max(...e.map(e=>e.bottom)),a=(t+n)/2,o=(r+i)/2;return e.map(e=>`${a-e.left}px ${o-e.top}px`)}function ia(e,{rects:t,duration:n,ease:r}){let i=ra(t);e.forEach((e,t)=>{Ai(e),e.style.transformOrigin=i[t],e.animate({transform:`scale(${ea})`,offset:1},{duration:n,easing:r,fill:`both`});let a=e.animate({opacity:0,offset:1},{duration:n*ta,easing:`linear`,fill:`both`});a.onfinish=()=>e.remove()})}function aa(e,{rects:t,from:n,duration:r,ease:i}){let a=ra(t);e.forEach((e,t)=>{let o=ji(e,n[t]);e.style.transformOrigin=a[t],e.animate({transform:`scale(${ea})`,offset:0},{duration:r,easing:i,fill:xi});let s=o.opacity>=1?0:o.opacity;e.animate([{opacity:s},{opacity:1}],{duration:r*na,easing:`linear`,fill:xi})})}function oa(e,t){let n=[],r=[],i=()=>{r.length>0&&n.push(r),r=[]};for(let n of e)t.has(n)?r.push(n):i();return i(),n}var sa={name:`groups`,runs:{claim:e=>e.length>=$i,enter:aa,exit:ia}};function ca(e,t){let n=e.length,r=t.length,i=[],a=[],o=0;for(;o<n&&o<r&&e[o]===t[o];)i.push(o),a.push(o++);if(o===n||o===r)return[i,a];let s=r-o+1,c=new Uint32Array((n-o+1)*s);for(let i=n-1;i>=o;i--){let n=(i-o)*s,a=n+s;for(let s=r-1;s>=o;s--){let r=s-o;c[n+r]=e[i]===t[s]?c[a+r+1]+1:Math.max(c[a+r],c[n+r+1])}}let l=o,u=o;for(;l<n&&u<r;)e[l]===t[u]?(i.push(l),a.push(u),l++,u++):c[(l-o+1)*s+u-o]>=c[(l-o)*s+u-o+1]?l++:u++;return[i,a]}var la=`\0n`,ua=0;function da(){return`${la}${ua++}`}function X(e){return e>=`0`&&e<=`9`}function fa(e){for(let t of e)if(X(t))return!0;return!1}function pa(e){let t=``;for(let n of e)!X(n)&&!ma.includes(n)&&(t+=n);return t}var ma=`.,'\xA0   `,ha=`+-−(#`,ga=`%.,!?:;)"'”’`,_a=/\p{Sc}/u;function va(e,t){return t.includes(e)||_a.test(e)}function ya(e){let t=0,n=e.length;for(;t<n&&va(e[t],ha);)t++;for(;n>t&&va(e[n-1],ga);)n--;if(t>=n||!X(e[t])||!X(e[n-1]))return!1;for(let r=t;r<n;r++){let t=e[r];if(!X(t)&&!ma.includes(t))return!1}return!0}function ba(e){return X(e)?`digit`:`symbol`}var xa=new Map;function Sa(e){let t=String(e),n=xa.get(t);if(n)return n;let r=`.`;try{r=new Intl.NumberFormat(e).formatToParts(1.1).find(e=>e.type===`decimal`)?.value??`.`}catch{}return xa.set(t,r),r}function Ca(e,t,n,r=`.`,i=da){let a=e.split(``);if(!t||t.length===0)return wa(a,i);let o=t.map(e=>e.string===`\xA0`?` `:e.string),s=n==null?ka(o,a,r):Ta(o,a,n,r),c=new Set;for(let[,e]of s)c.add(t[e].id);let l=[];for(let e=0;e<a.length;e++){let n=a[e],r=ba(n),o=n===` `?`\xA0`:n;if(s.has(e)){let n=s.get(e);l.push({id:t[n].id,string:o,kind:r})}else{let e=i();for(;c.has(e);)e=i();c.add(e),l.push({id:e,string:o,kind:r})}}return l}function wa(e,t){return e.map(e=>({id:t(),string:e===` `?`\xA0`:e,kind:ba(e)}))}function Ta(e,t,n,r){let i=new Map,a=Da(e,r),o=Da(t,r),s=(e,t)=>i.set(o[e],a[t]),c=0;for(;c<o.length&&o[c]<n;)c++;let l=o.length-a.length;if(l>0){let e=c-l;for(let t=0;t<e&&t<a.length;t++)s(t,t);for(let e=c;e<o.length;e++){let t=e-l;t>=0&&t<a.length&&s(e,t)}}else if(l<0){for(let e=0;e<c&&e<o.length;e++)s(e,e);for(let e=c;e<o.length;e++){let t=e-l;t>=0&&t<a.length&&s(e,t)}}else for(let n=0;n<o.length;n++)t[o[n]]===e[a[n]]&&s(n,n);let u=Oa(e,r),d=Oa(t,r);for(let n=1;n<=u.length&&n<=d.length;n++){let r=u[u.length-n],a=d[d.length-n];e[r]===t[a]&&i.set(a,r)}return i}function Ea(e,t){return e!==t&&ma.includes(e)}function Da(e,t){let n=[];for(let r=0;r<e.length;r++)Ea(e[r],t)||n.push(r);return n}function Oa(e,t){let n=[];for(let r=0;r<e.length;r++)Ea(e[r],t)&&n.push(r);return n}function ka(e,t,n){let r=new Map,i=0;for(;i<e.length&&i<t.length&&e[i]===t[i]&&!X(e[i]);)r.set(i,i),i++;let a=e.length,o=t.length;for(;a>i&&o>i&&e[a-1]===t[o-1]&&!X(e[a-1]);)r.set(o-1,a-1),a--,o--;let s=Na(e,i,a,n),c=Na(t,i,o,n),l=Ma(e,i,s),u=Ma(t,i,c);if(l>0&&u>0&&Math.abs(l-u)>=ja)return r;if(!f(i,s,i,c,!0))for(let e=1;s-e>=i&&c-e>=i;e++)d(s-e,c-e);if(s<a&&c<o){r.set(c,s);for(let e=1;s+e<a&&c+e<o;e++)d(s+e,c+e);f(s+1,a,c+1,o,!1)}function d(n,i){let a=e[n];X(a)||a===t[i]&&r.set(i,n)}function f(n,i,a,o,s){let c=Aa(e,n,i),l=Aa(t,a,o);if(c.length===l.length||!s){let n=Math.min(c.length,l.length);for(let i=0;i<n;i++){let n=c[i],a=l[i];e[n]===t[a]&&r.set(a,n)}return!1}let[u,d]=ca(c.map(t=>e[t]).reverse(),l.map(e=>t[e]).reverse());for(let e=0;e<u.length;e++){let t=c[c.length-1-u[e]],n=l[l.length-1-d[e]];r.set(n,t)}return u.length>0}return r}function Aa(e,t,n){let r=[];for(let i=t;i<n;i++)X(e[i])&&r.push(i);return r}var ja=3;function Ma(e,t,n){let r=0;for(let i=t;i<n;i++)X(e[i])&&r++;return r}function Na(e,t,n,r){for(let i=n-1;i>=t;i--)if(e[i]===r)return i;return n}var Pa=.45,Fa=.25,Ia=({line:e})=>e.clear;function La(e,t){let{delta:n,mover:r,duration:i,ease:a}=t;e.animate({transform:`translate(${n.x}px, ${n.y}px)`,offset:1},{duration:i,easing:a,fill:`both`}),r.animate({transform:`translate(0px, ${Ia(t)}px)`,offset:1},{duration:i,easing:a,fill:`both`});let o=r.animate({opacity:0,offset:1},{duration:i*Pa,easing:`linear`,fill:`both`});o.onfinish=()=>e.remove()}function Ra(e,t){let{mover:n,kind:r,duration:i,ease:a}=t;za(e,t);let o=ji(n,t.moverFrom),s=r===`digit`?-Ia(t):Ia(t);n.animate({transform:`translate(0px, ${o.ty+s}px)`,offset:0},{duration:i,easing:a,fill:xi});let c=o.opacity>=1?0:o.opacity;c<1&&n.animate([{opacity:c},{opacity:1}],{duration:i*Fa,easing:`linear`,fill:xi})}function za(e,t){let{delta:n,duration:r,ease:i}=t,{tx:a,ty:o}=t.from??Si(e);Ai(e);let s=n.x+a,c=n.y+o;s===0&&c===0||e.animate({transform:`translate(${s}px, ${c}px)`,offset:0},{duration:r,easing:i,fill:xi})}function Ba(e){return e.map(e=>({...e,kind:e.kind===`digit`||e.kind===`symbol`?e.kind:ba(e.string)}))}var Va={slot:!0,enter:Ra,persist:za,exit:La},Ha={name:`numbers`,touches:fa,claim:ya,segment:(e,t)=>t.previous?Ca(e,Ba(t.split()),t.cursor,Sa(t.locale),()=>t.id()):Ca(e,void 0,void 0,void 0,()=>t.id()),token:()=>`#`,affinity:(e,t)=>(fa(e)||fa(t))&&pa(e)===pa(t)?1:null,kinds:{digit:Va,symbol:Va}},Ua=[{...Ha,...sa,name:`classic`,kinds:{...Ha.kinds,text:Qi.animate.text}}];function Wa(){let e=new Set;return{reserve(t){e.add(t)},has(t){return e.has(t)},take(t,n){let r=t=>!e.has(t)&&!n?.has(t);if(r(t))return e.add(t),t;let i=1;for(;!r(`${t}~${i}`);)i++;let a=`${t}~${i}`;return e.add(a),a}}}function Ga(e){let t=[],n=[],r=()=>{n.length!==0&&(t.push({word:n.map(e=>e.string).join(``),segments:n}),n=[])};for(let t of e)t.string===`\xA0`||t.string===`
`?r():n.push(t);return r(),t}function Ka(e,t,n,r){if(t.length===0)return e;let i=[],a=[],o=()=>{if(a.length===0)return;let e=a.map(e=>e.string).join(``),o=si(t,e,{locale:n});if(o?.segment){let t=oi(o,r);i.push(...o.segment(e,{locale:n,id:t,split:()=>[]}))}else i.push(...a);a=[]};for(let t of e)t.string===`\xA0`||t.string===`
`?(o(),i.push(t)):a.push(t);return o(),i}function qa(e,t,n=Ua){let r=e.includes(`
`),i=n.some(e=>e.letters),a=!i&&(e.includes(` `)||r),o=Wa();if(r){let r=e.split(`
`),a=[],s=0;return r.forEach((e,n)=>{n>0&&(a.push({id:o.take(`newline-${s}`),string:`
`}),s+=1),e.length>0&&a.push(...Za(e,t,!i,s,o)),s+=e.length}),Ka(a,n,t,o)}return Ka(Za(e,t,a,0,o),n,t,o)}function Ja(e,t){return typeof Intl.Segmenter==`function`?Array.from(Xa(t,`grapheme`).segment(e),e=>e.segment):Array.from(e)}var Ya=new Map;function Xa(e,t){let n=`${String(e)}|${t}`,r=Ya.get(n);return r||(r=new Intl.Segmenter(e,{granularity:t}),Ya.set(n,r)),r}typeof requestIdleCallback==`function`&&typeof Intl.Segmenter==`function`&&requestIdleCallback(()=>{Xa(Qr.locale,`word`).segment(`a`),Xa(Qr.locale,`grapheme`).segment(`a`)});function Za(e,t,n,r,i){return typeof Intl.Segmenter<`u`?Qa(Xa(t,n?`word`:`grapheme`).segment(e)[Symbol.iterator](),r,i):eo(e,n,r,i)}function Qa(e,t,n){let r=[];for(let i of Array.from(e)){let e=t+i.index;i.segment===` `?r.push({id:n.take(`space-${e}`),string:`\xA0`}):r.push({id:$a(i.segment,e,n),string:i.segment})}return r}function $a(e,t,n){return n.has(e)?n.take(`${e}-${t}`):n.take(e)}function eo(e,t,n,r){let i=t?e.split(` `):e.split(``),a=[],o=n;return i.forEach((e,n)=>{t&&n>0&&(a.push({id:r.take(`space-${o}`),string:`\xA0`}),o+=1),a.push({id:$a(e,o,r),string:e}),o+=e.length}),a}var to=`torph-root`,no=`torph-item`,Z=`torph-id`,ro=`torph-kind`,io=`torph-slot`,Q=`torph-exiting`,ao=`torph-lingering`,oo=`torph-moving`,so=`torph-sr`,co=`torph-text`,lo=`torph-debug`,uo=`torph-will-change`,fo=`empty`,po=`--torph-ink-top`,mo=`--torph-ink-bottom`,ho=Symbol.for(`torph.debug`),go=Symbol.for(`torph.check`),_o={a:1,b:0,c:0,d:1},vo=(e,t)=>Math.abs(e-t)<1e-4;function yo(e){let{a:t,b:n,c:r,d:i}=e??_o;if(vo(t,1)&&vo(n,0)&&vo(r,0)&&vo(i,1))return e=>({x:e.left,y:e.top,w:e.width,h:e.height});let a=t*i-n*r,o=Math.abs(t)*Math.abs(i)-Math.abs(n)*Math.abs(r);return vo(a,0)||vo(o,0)?null:e=>{let s=(Math.abs(i)*e.width-Math.abs(r)*e.height)/o,c=(Math.abs(t)*e.height-Math.abs(n)*e.width)/o,l=e.left+e.width/2,u=e.top+e.height/2;return{x:(i*l-r*u)/a-s/2,y:(t*u-n*l)/a-c/2,w:s,h:c}}}function bo(e,t){return xo(e,Array.from(e.children).filter(e=>!e.hasAttribute(Q)&&!e.hasAttribute(so)&&!e.hasAttribute(co)&&e.tagName!==`BR`),t)}function xo(e,t,n){let r={},i=yo(n)??yo(),a=i(e.getBoundingClientRect());return t.forEach((e,t)=>{let n=e.getAttribute(Z)||`child-${t}`,o=i(e.getBoundingClientRect()),{tx:s,ty:c}=vi(e);r[n]={x:o.x-a.x-s,y:o.y-a.y-c,width:o.w}}),r}function So(e,t,n){let r=e[n],i=t[n];return!r||!i?{dx:0,dy:0}:{dx:r.x-i.x,dy:r.y-i.y}}function Co(e,t,n,r=`backward-first`){let[i,a]=r===`backward-first`?[`backward`,`forward`]:[`forward`,`backward`],o=r=>{if(r===`backward`){for(let r=e-1;r>=0;r--)if(n.has(t[r]))return t[r]}else for(let r=e+1;r<t.length;r++)if(n.has(t[r]))return t[r];return null};return o(i)??o(a)}function wo(e,t,n,r){let i=new Set(n.filter((n,i)=>r.has(n)&&!t.has(e[i]))),a=new Map;for(let r=0;r<e.length;r++){let o=e[r];t.has(o)&&a.set(o,Co(r,n,i,`forward-first`))}return a}var To,Eo=new Map,Do=32,Oo=!1;function ko(e){return`${e.fontStyle} ${e.fontWeight} ${e.fontSize} ${e.fontFamily}`}function Ao(e){if(!parseFloat(e.fontSize)||e.fontFeatureSettings&&e.fontFeatureSettings!==`normal`)return null;let t=e.fontVariantLigatures||`normal`;return{font:ko(e),ligatures:t!==`none`&&!(t.includes(`no-common-ligatures`)&&t.includes(`no-contextual`)),contextual:t!==`none`&&!t.includes(`no-contextual`)}}var jo=/^\P{M}\p{M}*/u,Mo=/\P{M}\p{M}*$/u,No=10;function Po(e,t,n){return e.measureText(t+n).width-e.measureText(t).width-e.measureText(n).width}function Fo(e,t,n){let r=Po(e,t,n);if(Math.abs(r)<.01||!(`letterSpacing`in e))return!1;e.letterSpacing=`${No}px`;let i=Po(e,t,n);return e.letterSpacing=`0px`,Math.abs(i-r)>=.01}function Io(e){To??=document.createElement(`canvas`);let t=To.getContext(`2d`);if(!t)return null;t.font=e,!Oo&&typeof document<`u`&&document.fonts&&(Oo=!0,document.fonts.addEventListener(`loadingdone`,()=>Eo.clear()));let n=Eo.get(e);n||(Eo.size>=Do&&Eo.clear(),Eo.set(e,n=new Map));let r=n;return(e,n)=>{if(!n||e.string===`
`||n.string===`
`)return!1;let i=Mo.exec(e.string)?.[0]?.replace(`\xA0`,` `),a=jo.exec(n.string)?.[0]?.replace(`\xA0`,` `);if(!i||!a)return!1;let o=`${i}
${a}`,s=r.get(o);return s===void 0&&(s=Fo(t,i,a),r.set(o,s)),s}}var Lo=`\0l`,Ro=e=>({id:Lo+e.map(e=>e.id).join(`\0`),string:e.map(e=>e.string).join(``)}),zo=/[\p{Script=Arabic}\p{Script=Syriac}\p{Script=Nko}\p{Script=Mongolian}\p{Script=Adlam}\p{Script=Mandaic}\p{Script=Hanifi_Rohingya}\p{Script=Devanagari}\p{Script=Bengali}\p{Script=Gurmukhi}\p{Script=Gujarati}\p{Script=Oriya}\p{Script=Tamil}\p{Script=Telugu}\p{Script=Kannada}\p{Script=Malayalam}\p{Script=Sinhala}\p{Script=Thai}\p{Script=Lao}\p{Script=Myanmar}\p{Script=Khmer}\p{Script=Tibetan}]/u,Bo=(e,t)=>e.string!==`
`&&zo.test(t.exec(e.string)?.[0]??``),Vo=/^[\p{P}\p{S}]$/u,Ho,Uo=new Map;function Wo(e,t,n){let r=e.getImageData(0,0,t,n).data,i=-1,a=-1;for(let e=0;e<n;e++)for(let n=0;n<t;n++)r[(e*t+n)*4+3]>128&&(i<0&&(i=e),a=e);return i<0?null:`${i}-${a}`}function Go(e,t,n,r){let i=Uo.get(e);i||(Uo.size>=Do&&Uo.clear(),Uo.set(e,i=new Map));let a=`${t}
${n}
${r}`,o=i.get(a);if(o!==void 0)return o;if(Ho===void 0&&(Ho=document.createElement(`canvas`).getContext(`2d`,{willReadFrequently:!0})),!Ho)return!1;let s=Ho;s.font=e;let c=Math.ceil(s.measureText(`M`).width*2)+8,l=Math.ceil(s.measureText(t+n+r).width)+16;s.canvas.width=Math.min(l,2048),s.canvas.height=Math.min(c*2,512),s.font=e;let u=c+4,d=(e,t,n)=>{s.globalCompositeOperation=n,s.fillText(e,t,u)},f=8+s.measureText(t+n).width-s.measureText(n).width,p=8+s.measureText(t+n+r).width-s.measureText(r).width;s.clearRect(0,0,s.canvas.width,s.canvas.height),d(t+n+r,8,`source-over`),d(t,8,`destination-out`),d(r,p,`destination-out`);let m=Wo(s,s.canvas.width,s.canvas.height);s.clearRect(0,0,s.canvas.width,s.canvas.height),d(n,f,`source-over`);let h=Wo(s,s.canvas.width,s.canvas.height);s.globalCompositeOperation=`source-over`;let g=m!==h;return i.set(a,g),g}function Ko(e,t){if(e.length<2)return e;let n=t?.ligatures?Io(t.font):null,r=e.map(e=>e.string).join(``),i=zo.test(r),a=t?.contextual&&/[\p{P}\p{S}]/u.test(r)?t.font:null;if(!n&&!i&&!a)return e;let o=e.map((t,r)=>{let a=e[r+1];return a?i&&Bo(t,Mo)&&Bo(a,jo)?!0:t.kind||a.kind?!1:n?n(t,a):!1:!1});if(a)for(let t=1;t<e.length-1;t++){let[n,r,i]=[e[t-1],e[t],e[t+1]];if(!Vo.test(r.string)||n.string===`
`||i.string===`
`)continue;let s=Mo.exec(n.string)?.[0],c=jo.exec(i.string)?.[0];!s||!c||Go(a,s,r.string,c)&&(o[t-1]=o[t]=!0)}let s=[];for(let t=0;t<e.length;t++){let n=t;for(;o[t];)t++;s.push(t===n?e[t]:Ro(e.slice(n,t+1)))}return s.length===e.length?e:s}var qo=e=>e.string===`\xA0`;function Jo(e){return[e.map(e=>e.string).join(``),...e.filter(e=>!qo(e)).map(e=>e.id)].join(`\0`)}function Yo(e,t){let n=new Map(e.map((e,t)=>[e.id,t])),r={before:[],after:[],keys:[]},i=(e,t)=>e.string!==`
`&&t.string!==`
`&&(qo(e)&&qo(t)||e.id===t.id&&e.string===t.string);for(let a=0;a<t.length;){let o=n.get(t[a].id);if(o===void 0||qo(t[a])||!i(t[a],e[o])){a++;continue}let s=a,c=o;for(;s+1<t.length&&c+1<e.length&&i(t[s+1],e[c+1]);)s++,c++;for(;s>a&&qo(t[s]);)s--,c--;s>a&&(r.after.push([a,s]),r.before.push([o,c]),r.keys.push(Jo(t.slice(a,s+1)))),a=s+1}return r}function Xo(e,t){let n=new Map(t.map((e,t)=>[e.id,t])),r=[];for(let i of e){let e=n.get(i[0].id);e!==void 0&&i.every((n,r)=>{let i=t[e+r];return!!i&&i.string===n.string&&(qo(n)||i.id===n.id)})&&r.push([e,e+i.length-1])}return r.sort((e,t)=>e[0]-t[0])}function Zo(e,t){let n=new Map;if(t.length===0)return{segments:e,parts:n};let r=new Map(t),i=[];for(let t=0;t<e.length;t++){let a=r.get(t);if(a===void 0){i.push(e[t]);continue}let o=e.slice(t,a+1),s={...Ro(o.filter(e=>!qo(e))),string:o.map(e=>e.string).join(``)};n.set(s.id,o),i.push(s),t=a}return{segments:i,parts:n}}var Qo=`0123456789$€£¥%,.`,$o,es=new Map,ts=!1;function ns(e,t){let n=`${e}\0${t}`,r=es.get(n);if(r)return r;$o??=document.createElement(`canvas`);let i=$o.getContext(`2d`);if(!i)return null;i.font=e;let a=i.measureText(t);if(!a.fontBoundingBoxAscent&&!a.fontBoundingBoxDescent)return null;let o={ascent:a.fontBoundingBoxAscent,descent:a.fontBoundingBoxDescent,top:a.actualBoundingBoxAscent,bottom:a.actualBoundingBoxDescent};return es.set(n,o),!ts&&document.fonts&&(ts=!0,document.fonts.addEventListener(`loadingdone`,()=>es.clear())),o}function rs(e,t,n){let r=parseFloat(e);return Number.isNaN(r)?n:e.trim().endsWith(`em`)?r*t:r}var is={inkTop:null,inkBottom:null,top:0,bottom:0},as,os;function ss(e,t){let n=ns(ko(e),t),r=parseFloat(e.fontSize);if(!n||!r||(as??=CSS.supports(`height: 1lh`),!as))return is;let i=rs(e.getPropertyValue(`--torph-fade`),r,.15*r),a=e.lineHeight===`normal`?n.ascent+n.descent:parseFloat(e.lineHeight),o=(n.ascent-n.descent)/2,s=n.top-o,c=n.bottom+o;os??=CSS.supports(`width: round(up, 1.5px, 1px)`);let l=os?Math.ceil:e=>e,u=e=>l(Math.max(0,i+e-a/2));return{inkTop:s/r,inkBottom:c/r,top:u(s),bottom:u(c)}}function cs(e,t){let n=0,r=0;for(let i=e;i&&i!==t;i=i.offsetParent)n+=i.offsetLeft,r+=i.offsetTop;return{x:n,y:r}}function ls(e,t){let n=document.createElement(e);return n.setAttribute(no,``),n.setAttribute(Z,t),n.setAttribute(`aria-hidden`,`true`),n}function us(e,t){let n=new Map,r=t.length?e.getBoundingClientRect():null,i=r&&bi(e),a=!!r&&!!i&&Math.abs(r.width-i.width)<.5&&Math.abs(r.height-i.height)<.5;for(let i of t){if(i.tagName===`BR`)continue;let t=getComputedStyle(i),{tx:o,ty:s}=vi(i,t),{width:c,height:l}=bi(i,t),u=a?i.getBoundingClientRect():null,{x:d,y:f}=u&&!fs(t.transform)&&Math.abs(u.width-c)<.5&&Math.abs(u.height-l)<.5?{x:u.left-r.left-e.clientLeft-o,y:u.top-r.top-e.clientTop-s}:cs(i,e),p=parseFloat(t.opacity);n.set(i,{left:d+o-(parseFloat(t.marginLeft)||0),top:f+s-(parseFloat(t.marginTop)||0),width:c,height:l,opacity:Number.isFinite(p)?p:1,scale:fs(t.transform)})}return n}function ds(e,t,n=!0){if(n)for(let e of t.keys())Ai(e);for(let t=e.length-1;t>=0;t--)e[t].tagName===`BR`&&(e[t].remove(),e.splice(t,1));e.forEach(e=>{let n=t.get(e);e.setAttribute(Q,``),e.style.position=`absolute`,e.style.pointerEvents=`none`,e.style.left=`${n.left}px`,e.style.top=`${n.top}px`,e.style.width=`${n.width}px`,e.style.height=`${n.height}px`,e.style.opacity=String(n.opacity),e.style.transform=n.scale})}function fs(e){let t=/^matrix\(([^)]+)\)$/.exec(e);if(!t)return``;let[n,r,i,a]=t[1].split(`,`).map(Number);return n===1&&r===0&&i===0&&a===1?``:`matrix(${n}, ${r}, ${i}, ${a}, 0, 0)`}function ps(e,t,n){if(t.size===0)return;let r=Array.from(e.children),i=new Set;for(let e of r){if(e.hasAttribute(Q))continue;let r=e.getAttribute(Z);if(!r||i.has(r))continue;let a=t.get(r);if(a){i.add(r);for(let t of a){let r=ls(`span`,t.id);ms(r,t,n),e.before(r)}e.remove()}}}function ms(e,t,n){if(t.kind?e.setAttribute(ro,t.kind):e.removeAttribute(ro),!n(t.kind??`text`)){e.removeAttribute(io),(e.firstElementChild||e.textContent!==t.string)&&(e.textContent=t.string);return}e.setAttribute(io,``);let r=e.firstElementChild;r||(e.textContent=``,r=document.createElement(`span`),e.appendChild(r)),r.textContent!==t.string&&(r.textContent=t.string)}function hs(e){return e.hasAttribute(io)?e.firstElementChild??e:e}function gs(e,t,n,r,i){let a=new Map;t.forEach(e=>{let t=e.getAttribute(Z);n.has(t)&&!e.hasAttribute(Q)&&a.set(t,e)}),Array.from(e.childNodes).forEach(e=>{e.nodeType===Node.TEXT_NODE&&e.remove()});let o=e.firstElementChild,s=t=>{for(;o?.hasAttribute(so)||o?.hasAttribute(Q);)o=o.nextElementSibling;t===o?o=o.nextElementSibling:e.insertBefore(t,o)};r.forEach(e=>{let t=a.get(e.id);if(t&&a.delete(e.id),t&&e.string===`
`!=(t.tagName===`BR`)&&(t===o&&(o=t.nextElementSibling),t.remove()),e.string===`
`)t&&t.tagName===`BR`?s(t):s(ls(`br`,e.id));else if(t&&t.tagName!==`BR`)t.style.transformOrigin=``,ms(t,e,i),s(t);else{let t=ls(`span`,e.id);ms(t,e,i),s(t)}})}function _s(e,t,n){return e.segments.flatMap(e=>{if(e.string.length<=1)return[e];let r=e.string.split(``).map((t,r)=>({id:n(`${e.id}:${r}`),string:t}));return t.set(e.id,r),r})}var vs=e=>e;function ys(e,t,n=vs){if(e.length===0||t.length===0)return 0;let[r]=ca(e.split(``).map(n),t.split(``).map(n));return r.length/Math.max(e.length,t.length)}function bs(e,t){let n=[],r=0;for(let i=0;i<e;i++)n.push(r),t.has(i)&&r++;return n}var xs=.4;function Ss(e,t,n,r){for(let r of e){let e=r.affinity?.(t,n);if(e!=null)return e}return ys(t,n,r)}var Cs=2500,ws=1e6;function Ts(e,t,n,r={}){let i=/[ \u00A0]/.test(t),a=t.includes(`
`),o=Ga(e),s=r.plugins??Ua,c=e=>si(s,e,{locale:n}),l=s.some(e=>e.letters),u=s.find(e=>e.fold)?.fold,d=Math.min(...s.map(e=>e.maxShift??1/0)),f=e=>{let t=c(e);return t?`\0p${t.name}\0${t.token?.(e)??e}`:e},p=!!u||s.some(e=>e.claim&&(!e.touches||e.touches(t)||o.some(t=>e.touches(t.word))));if(o.length<=1&&!i&&!a&&!p)return{segments:qa(t,n,s),splits:new Map};let m=[],h=[],g=t.split(/( |\u00A0|\n)/),_=[];for(let e of g)e===` `||e===`\xA0`||e===`
`?_.push(e):e.length>0&&(h.push(_),m.push(e),_=[]);let v=_,y=o.map(e=>e.word);if(y.length*m.length>ws)return{segments:qa(t,n,s),splits:new Map};let[b,x]=ca(y.map(f),m.map(f)),S=new Set(b),C=new Set(x),w=new Map;for(let e=0;e<x.length;e++)w.set(x[e],b[e]);let T=y.map((e,t)=>t).filter(e=>!S.has(e)),E=m.map((e,t)=>t).filter(e=>!C.has(e)),D=new Set;for(let e of E)for(let t of T)if(!D.has(t)&&f(m[e])===f(y[t])){w.set(e,t),D.add(t);break}D.size>0&&(T=T.filter(e=>!D.has(e)),E=E.filter(e=>!w.has(e)));let O=new Map,k=new Set,A=bs(y.length,S),j=bs(m.length,C);if(T.length*E.length<=Cs)for(let e of E){let t=-1,n=xs;for(let r of T){if(k.has(r)||A[r]!==j[e])continue;let i=Ss(s,y[r],m[e],u);i>n&&(n=i,t=r)}t>=0&&(O.set(e,t),k.add(t))}let M=[],N=0,P=!1;for(let t of e){let e=t.string===`\xA0`||t.string===`
`;!e&&!P&&M.push(N),P=!e,N+=t.string.length}N=0;let F=m.map((e,t)=>{N+=(h[t]??(t>0?[` `]:[])).length;let n=N;return N+=e.length,n}),I=m.map((e,t)=>{let n=w.get(t),r=n??O.get(t);if(r===void 0)return{mode:`fresh`};if(Math.abs(F[t]-M[r])>d)return{mode:`fresh`,was:r};let i=c(e);return i?{mode:`plugin`,oi:r,plugin:i}:n===void 0?{mode:`morph`,oi:r}:{mode:`reuse`,oi:r}}),L=I.filter(e=>e.mode===`plugin`).length===1?r.cursorIndex:void 0,R=Wa();for(let e of I){if(e.mode===`fresh`){if(e.was!==void 0)for(let t of o[e.was].segments)R.reserve(t.id);continue}let t=o[e.oi];if(e.mode===`reuse`||t.segments.length!==1)for(let e of t.segments)R.reserve(e.id)}let z=new Map,B=new Set(e.map(e=>e.id)),V=new Map,H=e=>{let t=V.get(e);return t||(t=_s(o[e],z,e=>R.take(e,B)),V.set(e,t)),t};for(let e of I)e.mode===`morph`&&H(e.oi);let U=[],ee=0;function te(e){for(let t of e)t===`
`?U.push({id:R.take(`newline-${ee}`),string:`
`}):U.push({id:R.take(`space-${ee}`),string:`\xA0`}),ee++}for(let e=0;e<m.length;e++){te(h[e]??(e>0?[` `]:[]));let t=I[e],r=m[e];if(t.mode===`reuse`)for(let e of o[t.oi].segments)U.push(e);else if(t.mode===`plugin`){let e=o[t.oi];U.push(...t.plugin.segment(r,{locale:n,previous:e.segments,split:()=>H(t.oi),cursor:L===void 0?void 0:L-ee,id:oi(t.plugin,R)}))}else if(t.mode===`morph`){let e=o[t.oi].word,n=H(t.oi),i=e.split(``),a=r.split(``),[s,c]=ca(i.map(u??vs),a.map(u??vs)),l=new Map;for(let e=0;e<c.length;e++){let t=n[s[e]];t&&l.set(c[e],t)}for(let e=0;e<a.length;e++)if(l.has(e)){let t=l.get(e);U.push({id:t.id,string:a[e]})}else U.push({id:R.take(`${r}~${e}`),string:a[e]})}else if(c(r)){let e=c(r);U.push(...e.segment(r,{locale:n,split:()=>[],id:oi(e,R)}))}else l?Ja(r,n).forEach((e,t)=>U.push({id:R.take(`${r}~${t}`),string:e})):U.push({id:R.take(r),string:r});ee+=r.length}return te(v),{segments:U,splits:z}}var Es=`
[${to}] {
  display: inline-block;
  position: relative;
  vertical-align: top;
  will-change: width, height;
  white-space: nowrap;
}

[${co}] {
  white-space: pre;
}

[${no}]:not(br) {
  display: inline-block;
  position: relative;
  transform: none;
  opacity: 1;
}

[${to}][${uo}] {
  will-change: transform, width, height;
}

[${so}] {
  position: absolute;
  width: 1px;
  height: 1px;
  margin: -1px;
  padding: 0;
  border: 0;
  overflow: hidden;
  clip-path: inset(50%);
  white-space: pre;
  -webkit-user-select: none;
  user-select: none;
}

[${io}] > span {
  display: inline-block;
}

[${io}] {
  --torph-top: 0px;
  --torph-bottom: 0px;
  padding-block: var(--torph-top) var(--torph-bottom);
  margin-block: calc(-1 * var(--torph-top)) calc(-1 * var(--torph-bottom));
  clip-path: inset(1px -100vw);
}

@supports (height: 1lh) {
  [${io}] {
    --torph-top: max(
      0px,
      var(--torph-fade, 0.15em) + var(${po}, 0.6em) - 0.5lh
    );
    --torph-bottom: max(
      0px,
      var(--torph-fade, 0.15em) + var(${mo}, 0.6em) - 0.5lh
    );
  }
}

@supports (height: 1lh) and (width: round(up, 1.5px, 1px)) {
  [${io}] {
    padding-block: round(up, var(--torph-top), 1px)
      round(up, var(--torph-bottom), 1px);
    margin-block: calc(-1 * round(up, var(--torph-top), 1px))
      calc(-1 * round(up, var(--torph-bottom), 1px));
  }
}

@supports (mask-clip: no-clip) or (-webkit-mask-clip: no-clip) {
  [${io}][${oo}] {
    --torph-mask: linear-gradient(
      to bottom,
      transparent,
      #000 var(--torph-fade, 0.15em),
      #000 calc(100% - var(--torph-fade, 0.15em)),
      transparent
    );
    -webkit-mask-image: var(--torph-mask);
    mask-image: var(--torph-mask);
    -webkit-mask-repeat: repeat-x;
    mask-repeat: repeat-x;
    -webkit-mask-clip: no-clip;
    mask-clip: no-clip;
  }
}

[${to}][${lo}] {
  outline: 2px solid magenta;
  [${no}] {
    outline: 2px solid cyan;
    outline-offset: -4px;
  }
}`,Ds=null,Os=0,ks=new Set;function As(e=[]){Os++,Ds||(Ds=document.createElement(`style`),Ds.dataset.torph=`true`,Ds.textContent=Es,document.head.appendChild(Ds));for(let t of e)ks.has(t)||(ks.add(t),Ds.textContent+=t)}function js(){Os--,!(Os>0||!Ds)&&(Ds.remove(),Ds=null,ks.clear())}function Ms(){if(typeof window>`u`)return{prefersReducedMotion:!1,destroy:()=>{}};let e=window.matchMedia(`(prefers-reduced-motion: reduce)`),t={prefersReducedMotion:e.matches,destroy:r};function n(e){t.prefersReducedMotion=e.matches}function r(){e.removeEventListener(`change`,n)}return e.addEventListener(`change`,n),t}var Ns=/\p{L}/u,Ps=/[\p{Script=Hebrew}\p{Script=Arabic}\p{Script=Syriac}\p{Script=Thaana}\p{Script=Nko}\p{Script=Samaritan}\p{Script=Mandaic}\p{Script=Adlam}\p{Script=Hanifi_Rohingya}]/u;function Fs(e){let t=Ns.exec(e)?.[0];return t&&Ps.test(t)?`rtl`:`ltr`}function Is(e,t,n,r){let i=(e,t)=>{let n=new Map,r=``;for(let i of e)t.has(i)?n.has(r)?n.get(r).push(i):n.set(r,[i]):r=i.getAttribute(Z);return n},a=i(e,t),o=new Map;for(let[e,t]of i(n,r))t.forEach((t,n)=>{let r=a.get(e)?.[n];r&&o.set(t,r).set(r,t)});return o}var Ls=e=>!!(e.animate||e.decorate||e.runs);function Rs(e){let t=e.flatMap(e=>[...Object.values(e.kinds??{}),e.animate?.text??{}].filter(e=>e.slot).map(e=>e.ink??Qo));return t.length?[...new Set(t.join(``))].join(``):null}function zs(e,t,n){e.style.getPropertyValue(t)!==n&&e.style.setProperty(t,n)}var Bs={...Qr,debug:!1},Vs=.1,Hs=100,Us=new WeakMap;function Ws(e,t){!t||Array.isArray(t)&&t.length===0||(Us.set(e,t),e.setAttribute(oo,``),(Array.isArray(t)?Promise.allSettled(t.map(e=>e.finished)):t.catch(()=>{})).then(()=>{Us.get(e)===t&&(Us.delete(e),e.removeAttribute(oo))}))}var Gs=(e,t)=>e.length===t.length?e.replace(/\u00A0/g,(e,n)=>t[n]):e.replace(/\u00A0/g,` `);function Ks(e){let t=document.createElement(`span`);t.setAttribute(co,``),t.setAttribute(`aria-hidden`,`true`);let n=document.createElement(`i`);n.style.cssText=`position: absolute; left: 0; top: 0`;for(let[e,t]of[[Hs,0],[0,Hs]]){let r=document.createElement(`i`);r.style.cssText=`position: absolute; left: ${e}px; top: ${t}px`,n.append(r)}return t.append(n),(e||`​`).split(`
`).forEach((e,n)=>{n>0&&t.append(document.createElement(`br`)),t.append(document.createTextNode(e))}),t}function qs(e,t){let n=e.firstElementChild,r=n.getBoundingClientRect(),[i,a]=Array.from(n.children,e=>{let t=e.getBoundingClientRect();return[(t.left-r.left)/Hs,(t.top-r.top)/Hs]}),o={a:i[0],b:i[1],c:a[0],d:a[1]},s=Array.from(e.childNodes).filter(e=>e.nodeType===Node.TEXT_NODE),c=getComputedStyle(e),l=c.direction===`rtl`,u=document.createRange(),d=0,f=0,p=[],m=t.map(e=>{if(e.string===`
`)return d++,f=0,null;let t=s[d],n=f+e.string.length;if(!t||n>t.length)return null;u.setStart(t,f),u.setEnd(t,n);let r=u.getBoundingClientRect();return p.push({rect:r,line:d,from:f,to:n}),f=n,r}),h=new Map;for(let e of p)h.has(e.line)||h.set(e.line,e.rect);if(p.every(({rect:e,line:t})=>{let n=h.get(t);return Number.isInteger(l?n.right-e.right:e.left-n.left)})&&p.length>h.size&&Math.abs(o.a-1)<.001&&Math.abs(o.b)<.001){let e=Ys(s,p,c,l);if(e){let t=0;for(let n=0;n<m.length;n++)m[n]&&(m[n]=e[t++])}}return{rects:m,rtl:l,frame:o}}var Js;function Ys(e,t,n,r){if(Js??=document.createElement(`canvas`).getContext(`2d`),!Js)return null;Js.font=ko(n),Js.fontKerning=n.fontKerning,`letterSpacing`in Js&&(Js.letterSpacing=n.letterSpacing),`wordSpacing`in Js&&(Js.wordSpacing=n.wordSpacing);let i=e=>Js.measureText(e).width,a=[];for(let n=0;n<t.length;){let o=t[n].line,s=[];for(;n<t.length&&t[n].line===o;)s.push(t[n++]);let c=e[o].data,l=s[0].rect,u=s.at(-1).rect,d=i(c.slice(s[0].from)),f=s.map((e,t)=>{if(t===0)return 0;let n=r?l.right-e.rect.right:e.rect.left-l.left,a=d-i(c.slice(e.from));return a>n-.01&&a<n+1.01?a:n+.5});f.push(r?l.right-u.left:u.right-l.left),s.forEach((e,t)=>{let n=f[t],i=f[t+1];a.push(r?new DOMRect(l.right-i,e.rect.top,i-n,e.rect.height):new DOMRect(l.left+n,e.rect.top,i-n,e.rect.height))})}return a}function Xs(e,{rects:t,frame:n,rtl:r}){let i=yo(n);if(!i)return;let a=null,o=e=>r?a.x+a.w-(e.x+e.w):e.x-a.x;e.forEach((e,n)=>{let r=t[n];if(!r||e.tagName===`BR`){a=null;return}let s=i(r);a??=s;let c=t[n+1],l=o(s),u=c?o(i(c)):l+s.w,d=`${(Math.round(u*64)-Math.round(l*64))/64}px`;e.style.width!==d&&(e.style.width=d)})}function Zs(e,t,n){let r=new Map;if(t.size===0)return r;let i=getComputedStyle(e).direction===`rtl`,a=document.createRange();for(let o of Array.from(e.children)){let e=o.getAttribute(Z),s=e&&t.get(e),c=o.firstChild;if(!s||!c||c.nodeType!==Node.TEXT_NODE)continue;let l=getComputedStyle(o),u=o.getBoundingClientRect().width/(Math.abs(n.a)*parseFloat(l.width)+Math.abs(n.c)*parseFloat(l.height)),d=0,f=s.map(e=>(a.setStart(c,d),d+=e.string.length,a.setEnd(c,d),a.getBoundingClientRect()));r.set(e,{rects:f,rtl:i,frame:{a:n.a*u,b:n.b*u,c:n.c*u,d:n.d*u},motion:[...ki(o)],width:parseFloat(o.style.width)})}return r}function Qs(e,t,n){if(n.size===0)return;let r=new Map(Array.from(e.children).map(e=>[e.getAttribute(Z),e]));for(let[e,i]of n){let n=t.get(e).map(e=>r.get(e.id)).filter(e=>!!e);if(n.length!==i.rects.length)continue;Xs(n,i);let a=n[n.length-1],o=n.slice(0,-1).reduce((e,t)=>e+parseFloat(t.style.width),0);a.style.width&&Number.isFinite(i.width-o)&&(a.style.width=`${Math.round((i.width-o)*64)/64}px`);for(let e of n)for(let t of i.motion){let n=t.effect;if(!n)continue;let r=e.animate(n.getKeyframes(),n.getTiming());r.currentTime=t.currentTime,Ei(e,r)}}}var $s=e=>Array.from(e.children).filter(e=>!e.hasAttribute(so)&&!e.hasAttribute(Q)&&!e.hasAttribute(co)),$=new Set,ec=!1,tc=!1;function nc(){ec||(ec=!0,queueMicrotask(()=>{ec=!1,rc()}))}function rc(){if(tc)return;tc=!0;let e=null;try{for(;$.size;){if($.size===1){let[t]=$;$.clear();try{for(;t.step(););}catch(t){e??=t}continue}let t=[...$];for($.clear();t.length;)t=t.filter(t=>{try{return t.step()}catch(t){return e??=t,!1}})}}finally{tc=!1}if(e)throw e}var ic=new Map;function ac(){let e=new Map,t=new Set([...ic.keys()].map(e=>e.getRootNode()));for(let n of t)if(n instanceof Document||n instanceof ShadowRoot)for(let t of n.getAnimations()){let n=t.effect?.target;n&&e.set(n,[...e.get(n)??[],t])}for(let[t,n]of ic)Promise.allSettled((e.get(t)??[]).map(e=>e.finished)).then(()=>n(t));ic.clear()}var oc=class{element;given={};options={};data;currentMeasures={};prevMeasures={};frame={a:1,b:0,c:0,d:1};previousSegments=[];renderedSegments=[];runParts=new Map;isInitialRender=!0;reducedMotion=null;srNode=null;textNode=null;generation=0;settling;hasSetup=!1;morphing=!1;ownsDir=!1;pending=null;steps=null;animations=null;plugins;owners;slotInk;isSlot=e=>e===`text`?this.plugins.some(e=>e.animate?.text?.slot):!!this.owners.get(e)?.kinds?.[e]?.slot;waits=[];abort=null;spent=new Set;shown=``;tween=null;tweening=!1;constructor({element:e,...t}){this.element=e,this.data=``,this.plugins=t.plugins??Ua,this.owners=ci(this.plugins),this.slotInk=Rs(this.plugins),this.configure(t),this.isDisabled()||this.setup()}configure(e){this.given={...this.given,...e};let t=Object.fromEntries(Object.entries(this.given).filter(([,e])=>e!==void 0)),{ease:n,...r}={...Bs,...t,ease:t.ease??this.plugins.find(e=>e.ease)?.ease??Bs.ease},{ease:i,duration:a}=ni(n,r.duration);this.options={...r,ease:i,duration:a},this.options.respectReducedMotion?this.reducedMotion??=Ms():(this.reducedMotion?.destroy(),this.reducedMotion=null),this.hasSetup&&(this.element.toggleAttribute(lo,!!this.options.debug),this.element.toggleAttribute(uo,!!this.options.willChange))}setup(){this.hasSetup||(this.hasSetup=!0,this.element.setAttribute(to,``),this.options.debug&&this.element.setAttribute(lo,``),this.options.willChange&&this.element.setAttribute(uo,``),this.ownsDir=!this.element.hasAttribute(`dir`),As(this.plugins.flatMap(e=>e.css??[])))}destroy(){$.delete(this),this.pending=null,this.steps=null,this.animations=null,this.generation++,clearTimeout(this.settling),this.morphing=!1,this.abort?.abort(),this.stopTween(),this.textNode?.removeAttribute(`aria-hidden`),this.textNode=null,this.reducedMotion?.destroy(),Gi(this.element),this.element.getAnimations().forEach(e=>e.cancel()),this.srNode?.remove(),this.srNode=null;for(let e of this.plugins)e.teardown?.(this.element);this.element.style.removeProperty(po),this.element.style.removeProperty(mo),this.element.removeAttribute(to),this.ownsDir&&=(this.element.removeAttribute(`dir`),!1),this.element.removeAttribute(lo),this.element.removeAttribute(uo),this.hasSetup&&(this.hasSetup=!1,js())}isDisabled(){return!!(this.options.disabled||this.reducedMotion?.prefersReducedMotion)}update(e,t){this.pending={value:e,cursorIndex:t},$.add(this),rc()}queue(e,t){this.pending={value:e,cursorIndex:t},$.add(this),nc()}step(){if(!this.steps){let e=this.pending;if(!e)return!1;this.pending=null,this.steps=e.frame?this.passing(e.value):this.morph(e.value,e.cursorIndex)}Oi(this.animations);try{return!this.steps.next().done||(this.steps=null,!1)}catch(e){throw this.steps=null,e}finally{this.animations=Di(),this.steps||(this.animations=null)}}*morph(e,t){let n=typeof e==`number`?e.toLocaleString(this.options.locale,{minimumFractionDigits:this.options.decimals,maximumFractionDigits:this.options.decimals}):e;if(n===this.data)return;if(this.data=n,this.stopTween(),this.isDisabled()){typeof n==`string`&&(this.srNode=null,this.textNode=null,this.generation++,this.morphing=!1,Gi(this.element),this.abort?.abort(),this.shown=n,this.element.textContent=n,this.previousSegments=[],this.renderedSegments=[],this.isInitialRender=!0);return}if(typeof document<`u`&&document.visibilityState===`hidden`&&(this.generation++,this.morphing=!1,Gi(this.element),this.abort?.abort(),this.isInitialRender=!0),this.setup(),this.data instanceof HTMLElement)throw Error(`HTMLElement not yet supported`);this.isInitialRender||(this.morphing&&this.options.onAnimationCancel?.(),this.morphing=!0,this.abort?.abort(),this.abort=new AbortController,this.waits=[],this.options.onAnimationStart?.());let r=(this.isInitialRender?void 0:this.plugins.find(e=>e.tween))?.tween(this.shown,this.data,{duration:this.options.duration})??[];r.length>0?(yield,this.syncAccessibleText(this.data),this.play(r)):yield*this.render(this.data,t)}*render(e,t){yield*this.createTextGroup(e,this.element,t),this.shown=e}*passing(e){this.abort?.abort(),this.abort=new AbortController,this.waits=[],yield*this.render(e)}play(e){let t=this.tween=new AbortController;this.tweening=!0,e.forEach((n,r)=>{let i=setTimeout(()=>{t.signal.aborted||this.pending||(r===e.length-1&&(this.tweening=!1),this.pending={value:n.value,frame:!0},$.add(this),rc())},n.at);t.signal.addEventListener(`abort`,()=>clearTimeout(i))})}stopTween(){this.tween?.abort(),this.tween=null,this.tweening=!1}*createTextGroup(e,t,n){let r=this.isInitialRender?null:getComputedStyle(t),i=r&&bi(t,r),a=r?this.readPlugins(e,r):new Map,o=r?wi(t):new Map,s=r&&Ao(r),c,l,u=this.plugins.find(e=>e.whole),d=u&&this.cutWhole(u,e);if(d)c=d,l=new Map;else if(this.previousSegments.length>0){let t=Ts(this.previousSegments,e,this.options.locale,{plugins:this.plugins,cursorIndex:n});c=t.segments,l=t.splits}else c=qa(e,this.options.locale,this.plugins),l=new Map;this.options.debug&&globalThis[go]?.(this.plugins,e,c);let f=c.length===0;f&&(c=[{id:fo,string:`​`}]);let p=c,m=p.map(e=>e.string).join(``),h=this.boxed(e),g=h?{before:[],after:[]}:this.textNode?Yo(this.previousSegments,p):{before:[],after:Xo([...this.runParts.values()],p)},_=Zo(p,g.after);c=Ko(_.segments,s);let v=new Set(c.map(e=>e.id)),y=e=>e.some(e=>this.isSlot(e.kind??`text`)),b=r&&this.slotInk&&(y(c)||y(this.renderedSegments))?ss(r,this.slotInk):is;if(!i){if(yield,this.syncText(e),this.rest(Gs(m,e)),this.previousSegments=p,this.renderedSegments=p,this.runParts=new Map,this.isInitialRender=!1,t.style.width=``,t.style.height=``,h){yield;let e=this.readSplit(new Map,null,[]);yield,this.split(e)}return}let{width:x,height:S}=i,C=new Map([...this.runParts].filter(([e])=>!v.has(e)).map(([e,t])=>[e,Ko(t,s)])),w=this.textNode?this.readSplit(l,s,g.before):null,T=w?null:Zs(t,C,this.frame);yield,b.inkTop!==null&&b.inkBottom!==null&&(zs(t,po,`${b.inkTop.toFixed(4)}em`),zs(t,mo,`${b.inkBottom.toFixed(4)}em`));for(let e of this.plugins){let n=e.prepare;n&&this.guard(()=>n(t,a.get(e)),e,`prepare`)}w?this.split(w):(ps(t,C,this.isSlot),Qs(t,C,T)),yield;let E=w?null:Zs(t,l,this.frame);yield,E&&(ps(t,l,this.isSlot),Qs(t,l,E)),this.syncText(e);let D=Ks(Gs(m,e));D.style.cssText=`position: absolute; left: 0; top: 0; visibility: hidden`,t.append(D),yield;let O=qs(D,c);this.frame=O.frame,this.prevMeasures=bo(this.element,O.frame);let k=Array.from(t.children).filter(e=>e!==D&&!e.hasAttribute(so)),A=k.filter(e=>!e.hasAttribute(Q)),j=k.filter(e=>!v.has(e.getAttribute(Z))&&!e.hasAttribute(Q)),M=new Set(j),N=A.map(e=>e.getAttribute(Z)),P=wo(A,M,N,v),F=Math.max(0,...this.plugins.map(e=>e.linger??0))*this.options.duration,I=F>0?null:us(t,j),L=this.lingering(),R=L.length?us(t,L):null,z=new Map(this.renderedSegments.map(e=>[e.id,e.string])),B=this.claimRuns(oa(A,new Set(j.filter(e=>e.tagName!==`BR`))),`exit`,this.renderedSegments);if(yield,D.remove(),R&&this.collapse(L,R,!0),I){ds(j,I);for(let e of j)o.delete(e)}else for(let e of j)e.setAttribute(Q,``),e.setAttribute(ao,``);gs(t,k,v,c,this.isSlot),Xs($s(t),O),yield,this.currentMeasures=bo(this.element,O.frame);let V=j.filter(e=>e.hasAttribute(ao)),H=V.length?xo(t,V,O.frame):{},U=c.reduce((e,t)=>t.string===`
`?e+1:e,1),ee=parseFloat(r?.lineHeight??``),te=ee>0?ee:(t.offsetHeight||20*U)/U,ne={height:te,clear:te+b.top+b.bottom};yield,t.style.width=`${x}px`,yield;let re=bo(this.element,O.frame),ie=this.readStyles(c),ae=this.rectsOf(B.claimed);yield,t.style.width=``;let oe=j.filter(e=>e.getAttribute(Z)!==fo&&!B.taken.has(e)),se=ie.children.filter(e=>!e.hasAttribute(Q)),ce=new Set(N),le={states:a,line:ne,animate:(e,t,n,r)=>Ti(o,e,t,n,r),arriving:0,leaving:oe.length,was:z,pairs:Is(A,M,se,new Set(se.filter(e=>!ce.has(e.getAttribute(Z)))))};this.updateStyles(c,re,le,ie),this.moveRuns(ae,`exit`,le);for(let e of j)e.getAttribute(Z)===fo&&e.remove();if(oe.forEach((e,t)=>{let n=e.getAttribute(Z),r=e.hasAttribute(ao),i=P.get(e),{dx:a,dy:o}=!r&&i?So(this.currentMeasures,this.prevMeasures,i):{dx:0,dy:0};if(r){let{dx:t,dy:r}=So(this.prevMeasures,H,n);(t||r)&&e.animate([{transform:`translate(${t}px, ${r}px)`},{transform:`none`}],{duration:this.options.duration,easing:this.options.ease,composite:`add`})}this.move(`exit`,e.getAttribute(ro)??`text`,e,{x:a,y:o},t,le,()=>{e.hasAttribute(ao)?this.spent.add(e):e.remove()})}),V.length){let e=this.abort.signal;this.waits.push(new Promise(t=>setTimeout(()=>{e.aborted||this.closeUp(),t()},F)))}if(this.previousSegments=p,this.renderedSegments=c,this.runParts=_.parts,f)Yi(t,x,S,this.options.duration);else{let e=qi(t,x,S);if(e){yield;let n=bi(t);yield,Ji(t,e,n,this.options.duration,this.options.ease)}}this.settle()}rest(e){for(let e of Array.from(this.element.childNodes))e!==this.srNode&&e.remove();this.textNode=Ks(e),this.element.append(this.textNode)}boxed(e){return this.plugins.some(t=>t.boxes?.(e))}readSplit(e,t,n){let r=Ko(Zo(this.previousSegments,n).segments,t).flatMap(t=>e.get(t.id)??[t]);return{segments:r,layout:qs(this.textNode,r)}}split({segments:e,layout:t}){this.textNode.remove(),this.textNode=null,gs(this.element,[],new Set(e.map(e=>e.id)),e,this.isSlot),Xs($s(this.element),t),this.renderedSegments=e}settle(){let e=++this.generation,t=()=>{if(e!==this.generation||!this.hasSetup)return;if(this.waits.length>0){Promise.allSettled(this.waits.splice(0)).then(t);return}let n=this.element.getAnimations({subtree:!0}).filter(e=>(e.playState===`running`||e.playState===`paused`)&&e.effect?.getComputedTiming().endTime!==1/0);n.length>0?Promise.allSettled(n.map(e=>e.finished)).then(t):Wi(this.element)?requestAnimationFrame(t):(this.boxed(this.shown)||this.rest(this.shown),this.morphing&&!this.tweening&&(this.morphing=!1,this.options.onAnimationComplete?.()))};clearTimeout(this.settling),this.settling=setTimeout(t,this.options.duration)}readPlugins(e,t){let n=new Map;for(let r of this.plugins){let i=!r.touches||Ls(r)||r.touches(e)||this.previousSegments.some(e=>e.kind&&this.owners.get(e.kind)===r);n.set(r,i&&r.read?r.read(this.element,t,{from:this.shown,to:e}):r.idle)}return n}cutWhole(e,t){let n=Wa();for(let e of this.previousSegments)n.reserve(e.id);return e.whole(t,{locale:this.options.locale,previous:this.previousSegments,id:oi(e,n)})}lingering(){return Array.from(this.element.children).filter(e=>e.hasAttribute(ao))}collapse(e,t,n=!1){ds(e,t,!1);let r=this.options.duration*.3;for(let t of e)if(t.removeAttribute(ao),this.spent.delete(t))t.remove();else if(n)for(let e of t.getAnimations()){let t=Number(e.effect?.getComputedTiming().endTime)-Number(e.currentTime??0);Number.isFinite(t)&&t>r&&e.updatePlaybackRate(t/r)}}closeUp(){let e=this.element,t=this.lingering();if(t.length===0)return;let n=bo(e,this.frame),r=bi(e),i=Array.from(e.children).filter(e=>!e.hasAttribute(Q)&&n[e.getAttribute(Z)??``]),a=new Map(i.map(e=>[e,Si(e)]));this.collapse(t,us(e,t));let o=bo(e,this.frame);for(let e of i){let{dx:t,dy:r}=So(n,o,e.getAttribute(Z));!t&&!r||Zi(e,{previous:a.get(e),deltaX:t,deltaY:r,isNew:!1,duration:this.options.duration,ease:this.options.ease})}Ki(e,r.width,r.height,this.options.duration,this.options.ease)}claimRuns(e,t,n){let r=new Set,i=[],a=new Map(n.map(e=>[e.id,e]));for(let n of e){let e=n.map(e=>{let t=e.getAttribute(Z);return a.get(t)??{id:t,string:e.textContent??``}}),o=this.plugins.find(n=>n.runs?.claim(e,t));if(o?.runs[t]){for(let e of n)r.add(e);i.push([o,n])}}return{taken:r,claimed:i}}rectsOf(e){return e.map(([e,t])=>[e,t,t.map(e=>e.getBoundingClientRect())])}moveRuns(e,t,n,r){for(let[i,a,o]of e){let e={rects:o,from:a.map(e=>r?.get(e)),line:n.line,state:n.states.get(i),duration:this.options.duration,ease:this.options.ease,animate:n.animate,signal:this.abort.signal};this.wait(this.guard(()=>i.runs[t](a,e),i,`runs`,t),t===`exit`?a:void 0),a.forEach((e,i)=>{let o=e.getAttribute(Z);this.decorate(t,e.getAttribute(ro)??`text`,e,n,{mover:hs(e),delta:{x:0,y:0},from:r?.get(e),index:i,arriving:t===`enter`?a.length:0,leaving:t===`exit`?a.length:0,was:n.was.get(o),run:!0,animate:n.animate})})}}decorate(e,t,n,r,i){for(let a of this.plugins)for(let o of[a.decorate?.[t]?.[e],a.decorate?.[`*`]?.[e]]){if(!o)continue;let s={...i,kind:t,line:r.line,duration:this.options.duration,ease:this.options.ease,signal:this.abort.signal,state:r.states.get(a)};this.wait(this.guard(()=>o(n,s),a,`decorate`,t,e))}}move(e,t,n,r,i,a,o,s,c){let l=n.getAttribute(Z),u={kind:t,mover:hs(n),delta:r,from:s,moverFrom:c,line:a.line,duration:this.options.duration,ease:this.options.ease,animate:(e,t,i)=>a.animate(e,t,i,e===n?r:void 0),signal:this.abort.signal,index:i,arriving:a.arriving,leaving:a.leaving,was:a.was.get(l),replaces:e===`enter`?a.pairs.get(n):void 0,replacedBy:e===`exit`?a.pairs.get(n):void 0},d=this.hook(t,e),f;if(d){let[r,i,o]=d,s={...u,state:a.states.get(r)};f=this.guard(()=>i(n,s),r,o,t,e),this.wait(f,e===`exit`?[n]:void 0)}else f=o();this.decorate(e,t,n,a,u),Ws(n,f)}guard(e,t,n,r,i){let a=this.options.debug?globalThis[ho]:void 0;return a?a([t.name,n,r,i].filter(Boolean).join(`.`),e):e()}wait(e,t){if(Array.isArray(e)||e instanceof Promise){let n=Array.isArray(e)?Promise.allSettled(e.map(e=>e.finished)):e.catch(()=>{});this.waits.push(n.then(()=>t?.forEach(this.leave)))}else if(t){ic.size===0&&queueMicrotask(ac);for(let e of t)ic.set(e,this.leave)}}leave=e=>{e.hasAttribute(ao)?this.spent.add(e):e.isConnected&&e.remove()};hook(e,t){for(let n of this.plugins){let r=n.animate?.[e]?.[t];if(r)return[n,r,`animate`];let i=this.owners.get(e)===n&&n.kinds?.[e]?.[t];if(i)return[n,i,`kinds`]}}readStyles(e){let t=Array.from(this.element.children).filter(e=>!e.hasAttribute(so)),n=t.filter(e=>!e.hasAttribute(Q)&&e.tagName!==`BR`&&e.getAttribute(Z)!==fo),r=new Set(n.filter(e=>!this.prevMeasures[e.getAttribute(Z)])),i=new Map;for(let e of n)if(i.set(e,Si(e)),r.has(e)&&e.hasAttribute(ro)){let t=hs(e);t!==e&&i.set(t,Si(t))}let a=this.claimRuns(oa(n,r),`enter`,e);return{children:t,settled:n,arriving:r,previous:i,together:a.taken,runs:this.rectsOf(a.claimed)}}updateStyles(e,t,n,{children:r,settled:i,arriving:a,previous:o,together:s,runs:c}){let l=e.map(e=>e.id),u=new Map(e.map(e=>[e.id,e.kind])),d=new Map(e.map(e=>[e.id,e.string]));n.arriving=i.filter(e=>a.has(e)&&!s.has(e)).length,this.moveRuns(c,`enter`,n,o);let f={enter:0,persist:0},p=new Set(l.filter(e=>this.prevMeasures[e]));r.forEach((r,i)=>{if(r.hasAttribute(Q)||r.tagName===`BR`||s.has(r))return;let a=r.getAttribute(Z)||`child-${i}`;if(a===fo)return;let c=!this.prevMeasures[a],m=c?Co(e.findIndex(e=>e.id===a),l,p):a,{dx:h,dy:g}=m?So(this.prevMeasures,t,m):{dx:0,dy:0};if(!c&&Math.abs(h)<Vs&&Math.abs(g)<Vs&&n.was.get(a)===d.get(a))return;let _=c?`enter`:`persist`;this.move(_,u.get(a)??`text`,r,{x:h,y:g},f[_]++,n,()=>c?void ji(r,o.get(r)):Zi(r,{previous:o.get(r),deltaX:h,deltaY:g,isNew:c,duration:this.options.duration,ease:this.options.ease}),o.get(r),o.get(hs(r)))})}syncText(e){if(this.syncAccessibleText(this.data),this.ownsDir){let t=Fs(e);this.element.getAttribute(`dir`)!==t&&this.element.setAttribute(`dir`,t)}}syncAccessibleText(e){if(!this.srNode||this.srNode.parentNode!==this.element){let e=document.createElement(`span`);e.setAttribute(so,``),this.element.prepend(e),this.srNode=e}this.srNode.textContent=e}},sc=window.matchMedia(`(prefers-reduced-motion: reduce)`),cc=document.querySelector(`[data-latest-commit]`);if(cc){let e=cc.querySelector(`[data-commit-label]`),t=(0,r.createRoot)(e),n=`Loading update...`,i=()=>{let e=(0,a.createElement)(`span`,{className:`block truncate rounded-full bg-white px-2.5 py-1 text-[11px] leading-5 text-gray-900`},n);t.render(sc.matches?e:(0,a.createElement)(Zr,{preset:`chromatic`,theme:`dark`,strength:.7,style:{width:`100%`,background:`#ffffff`}},e))};e.className=``,sc.addEventListener(`change`,i),i(),fetch(cc.dataset.feedUrl,{headers:{Accept:`application/json`}}).then(async e=>{if(!e.ok)throw Error(`Latest commit request failed (${e.status}).`);let t=await e.json();if(t.commit===null)n=`No updates yet`;else if(typeof t.commit?.title==`string`&&typeof t.commit?.url==`string`)n=t.commit.title,cc.href=t.commit.url;else throw Error(`The latest commit response is invalid.`);cc.title=n,cc.setAttribute(`aria-label`,`Latest commit: ${n}`),i()}).catch(e=>{n=`Update unavailable`,cc.title=`The latest commit could not be loaded. Open Updates to view the status.`,cc.setAttribute(`aria-label`,cc.title),i(),console.error(`Unable to load the latest GitHub commit.`,e)})}document.querySelectorAll(`[data-copy-command]`).forEach(e=>{let t=e.querySelector(`[data-copy-label]`),n=e.parentElement.querySelector(`[data-copy-status]`),r=new oc({element:t,duration:350}),i;r.update(`Copy`),e.hidden=!1,e.addEventListener(`click`,async()=>{clearTimeout(i),e.disabled=!0,n.textContent=``;try{await navigator.clipboard.writeText(e.dataset.copyText),r.update(`Copied`),n.textContent=`Clone command copied.`}catch(e){r.update(`Copy failed`),n.textContent=`Copy failed. Please select and copy the command manually.`,console.error(`Unable to copy the clone command.`,e)}finally{e.disabled=!1,i=setTimeout(()=>r.update(`Copy`),2500)}})});