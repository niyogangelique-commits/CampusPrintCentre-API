package com.campusprintcentre;
import android.app.*;import android.os.*;import android.content.*;import android.view.*;import android.widget.*;import org.json.*;

public class MainActivity extends Activity {
 EditText username,password; Button login; TextView message;
 @Override public void onCreate(Bundle b){super.onCreate(b); if(!Api.token(this).isEmpty()){startActivity(new Intent(this,DashboardActivity.class));finish();return;} setContentView(R.layout.activity_login); username=findViewById(R.id.username);password=findViewById(R.id.password);login=findViewById(R.id.login);message=findViewById(R.id.message);
 login.setOnClickListener(v->{String u=username.getText().toString().trim(),p=password.getText().toString();if(u.isEmpty()||p.isEmpty()){message.setText("Enter username and password");return;} login.setEnabled(false); new Thread(()->{try{JSONObject d=new JSONObject();d.put("username",u);d.put("password",p);JSONObject r=Api.request("login","POST",d,null);JSONObject user=r.getJSONObject("user");Api.saveSession(this,r.getString("token"),user.getString("role"),user.getString("full_name"));runOnUiThread(()->{startActivity(new Intent(this,DashboardActivity.class));finish();});}catch(Exception e){runOnUiThread(()->{login.setEnabled(true);message.setText("Login failed: "+e.getMessage());});}}).start();}); }
}
